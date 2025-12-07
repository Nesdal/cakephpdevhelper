<?php

declare(strict_types=1);

namespace CodeExplorer\Services;

class DependencyMapper
{
    private ASTParser $parser;
    private FileScanner $scanner;

    public function __construct(ASTParser $parser, FileScanner $scanner)
    {
        $this->parser = $parser;
        $this->scanner = $scanner;
    }

    public function analyzeFileDependencies(string $code, string $filePath): array
    {
        $structure = $this->parser->parseFile($code);
        
        if (!$structure || isset($structure['error'])) {
            return [
                'nodes' => [],
                'edges' => [],
                'error' => $structure['error'] ?? 'Failed to parse file'
            ];
        }

        $nodes = [];
        $edges = [];

        // Add main class(es) from the file
        foreach ($structure['classes'] as $class) {
            $classId = $class['name'];
            $nodes[$classId] = [
                'id' => $classId,
                'type' => $this->determineClassType($class, $filePath),
                'file' => $filePath,
                'namespace' => $structure['namespace'],
            ];

            // Add parent class dependency
            if ($class['extends']) {
                $parentId = $this->getShortName($class['extends']);
                if (!isset($nodes[$parentId])) {
                    $nodes[$parentId] = [
                        'id' => $parentId,
                        'type' => 'class',
                        'external' => true,
                    ];
                }
                $edges[] = [
                    'source' => $classId,
                    'target' => $parentId,
                    'type' => 'extends',
                ];
            }

            // Add interface dependencies
            foreach ($class['implements'] as $interface) {
                $interfaceId = $this->getShortName($interface);
                if (!isset($nodes[$interfaceId])) {
                    $nodes[$interfaceId] = [
                        'id' => $interfaceId,
                        'type' => 'interface',
                        'external' => true,
                    ];
                }
                $edges[] = [
                    'source' => $classId,
                    'target' => $interfaceId,
                    'type' => 'implements',
                ];
            }

            // Add trait dependencies
            foreach ($class['traits'] as $trait) {
                $traitId = $this->getShortName($trait);
                if (!isset($nodes[$traitId])) {
                    $nodes[$traitId] = [
                        'id' => $traitId,
                        'type' => 'trait',
                        'external' => true,
                    ];
                }
                $edges[] = [
                    'source' => $classId,
                    'target' => $traitId,
                    'type' => 'uses',
                ];
            }

            // Analyze method calls for dependencies
            foreach ($class['methods'] as $method) {
                foreach ($method['calls'] ?? [] as $call) {
                    $this->processCall($call, $classId, $nodes, $edges);
                }
            }
        }

        // Add dependencies from use statements
        foreach ($structure['uses'] as $use) {
            $useName = $this->getShortName($use['name']);
            $alias = $use['alias'] ?? $useName;
            
            // Check if this use is actually referenced
            $isReferenced = false;
            foreach ($edges as $edge) {
                if ($edge['target'] === $useName || $edge['target'] === $alias) {
                    $isReferenced = true;
                    break;
                }
            }
            
            if (!$isReferenced && !isset($nodes[$useName])) {
                $nodes[$useName] = [
                    'id' => $useName,
                    'type' => $this->determineTypeFromNamespace($use['name']),
                    'namespace' => $this->getNamespace($use['name']),
                    'imported' => true,
                ];
            }
        }

        return [
            'nodes' => array_values($nodes),
            'edges' => $edges,
            'namespace' => $structure['namespace'],
        ];
    }

    public function buildProjectDependencyGraph(?string $directory = null): array
    {
        $files = $this->scanner->findPhpFiles($directory);
        
        $allNodes = [];
        $allEdges = [];
        $fileMap = []; // Map class names to files

        foreach ($files as $file) {
            $code = $this->scanner->getFileContent($file['path']);
            if (!$code) continue;

            $structure = $this->parser->parseFile($code);
            if (!$structure || isset($structure['error'])) continue;

            foreach ($structure['classes'] as $class) {
                $classId = $class['name'];
                $fileMap[$classId] = $file['path'];
                
                $allNodes[$classId] = [
                    'id' => $classId,
                    'type' => $this->determineClassType($class, $file['path']),
                    'file' => $file['path'],
                    'namespace' => $structure['namespace'],
                    'methods' => count($class['methods']),
                    'properties' => count($class['properties']),
                ];

                // Add inheritance
                if ($class['extends']) {
                    $parentId = $this->getShortName($class['extends']);
                    $allEdges[] = [
                        'source' => $classId,
                        'target' => $parentId,
                        'type' => 'extends',
                    ];
                }

                // Add interfaces
                foreach ($class['implements'] as $interface) {
                    $interfaceId = $this->getShortName($interface);
                    $allEdges[] = [
                        'source' => $classId,
                        'target' => $interfaceId,
                        'type' => 'implements',
                    ];
                }

                // Add trait usage
                foreach ($class['traits'] as $trait) {
                    $traitId = $this->getShortName($trait);
                    $allEdges[] = [
                        'source' => $classId,
                        'target' => $traitId,
                        'type' => 'uses',
                    ];
                }
            }

            // Also track interfaces
            foreach ($structure['interfaces'] as $interface) {
                $interfaceId = $interface['name'];
                $allNodes[$interfaceId] = [
                    'id' => $interfaceId,
                    'type' => 'interface',
                    'file' => $file['path'],
                    'namespace' => $structure['namespace'],
                ];
            }

            // Track traits
            foreach ($structure['traits'] as $trait) {
                $traitId = $trait['name'];
                $allNodes[$traitId] = [
                    'id' => $traitId,
                    'type' => 'trait',
                    'file' => $file['path'],
                    'namespace' => $structure['namespace'],
                ];
            }
        }

        // Filter edges to only include nodes that exist in the project
        $validEdges = [];
        foreach ($allEdges as $edge) {
            // Only include if both source and target exist
            if (isset($allNodes[$edge['source']]) && isset($allNodes[$edge['target']])) {
                $validEdges[] = $edge;
            } elseif (isset($allNodes[$edge['source']])) {
                // Keep edge but mark target as external
                if (!isset($allNodes[$edge['target']])) {
                    $allNodes[$edge['target']] = [
                        'id' => $edge['target'],
                        'type' => $this->guessTypeFromName($edge['target']),
                        'external' => true,
                    ];
                }
                $validEdges[] = $edge;
            }
        }

        return [
            'nodes' => array_values($allNodes),
            'edges' => $validEdges,
            'stats' => [
                'totalClasses' => count(array_filter($allNodes, fn($n) => !($n['external'] ?? false))),
                'totalEdges' => count($validEdges),
            ],
        ];
    }

    public function getClassDependencies(string $className): array
    {
        $graph = $this->buildProjectDependencyGraph();
        
        $relatedNodes = [$className];
        $relatedEdges = [];

        // Find all direct connections
        foreach ($graph['edges'] as $edge) {
            if ($edge['source'] === $className || $edge['target'] === $className) {
                $relatedEdges[] = $edge;
                $relatedNodes[] = $edge['source'];
                $relatedNodes[] = $edge['target'];
            }
        }

        $relatedNodes = array_unique($relatedNodes);

        // Filter nodes to only related ones
        $nodes = array_filter($graph['nodes'], fn($n) => in_array($n['id'], $relatedNodes));

        return [
            'nodes' => array_values($nodes),
            'edges' => $relatedEdges,
            'center' => $className,
        ];
    }

    private function processCall(array $call, string $sourceClass, array &$nodes, array &$edges): void
    {
        if ($call['type'] === 'static') {
            $targetClass = $this->getShortName($call['class']);
            if ($targetClass !== 'self' && $targetClass !== 'static' && $targetClass !== 'parent') {
                if (!isset($nodes[$targetClass])) {
                    $nodes[$targetClass] = [
                        'id' => $targetClass,
                        'type' => 'class',
                        'external' => true,
                    ];
                }
                
                // Avoid duplicate edges
                $edgeKey = "{$sourceClass}->{$targetClass}";
                $exists = false;
                foreach ($edges as $e) {
                    if ($e['source'] === $sourceClass && $e['target'] === $targetClass && $e['type'] === 'calls') {
                        $exists = true;
                        break;
                    }
                }
                
                if (!$exists) {
                    $edges[] = [
                        'source' => $sourceClass,
                        'target' => $targetClass,
                        'type' => 'calls',
                    ];
                }
            }
        }
    }

    private function determineClassType(array $class, string $filePath): string
    {
        // CakePHP naming conventions
        if (str_ends_with($class['name'], 'Controller')) {
            return 'controller';
        }
        if (str_ends_with($class['name'], 'Table')) {
            return 'table';
        }
        if (str_contains($filePath, '/Entity/') || str_ends_with($filePath, '/Entity.php')) {
            return 'entity';
        }
        if (str_ends_with($class['name'], 'Command')) {
            return 'command';
        }
        if (str_ends_with($class['name'], 'Component')) {
            return 'component';
        }
        if (str_ends_with($class['name'], 'Behavior')) {
            return 'behavior';
        }
        if (str_ends_with($class['name'], 'Helper')) {
            return 'helper';
        }
        if (str_ends_with($class['name'], 'Middleware')) {
            return 'middleware';
        }
        if (str_ends_with($class['name'], 'Service')) {
            return 'service';
        }
        if (str_ends_with($class['name'], 'Form')) {
            return 'form';
        }
        if ($class['isAbstract']) {
            return 'abstract';
        }
        
        return 'class';
    }

    private function determineTypeFromNamespace(string $fullName): string
    {
        if (str_contains($fullName, '\\Controller\\')) {
            return 'controller';
        }
        if (str_contains($fullName, '\\Model\\Table\\')) {
            return 'table';
        }
        if (str_contains($fullName, '\\Model\\Entity\\')) {
            return 'entity';
        }
        if (str_contains($fullName, '\\Command\\')) {
            return 'command';
        }
        
        return 'class';
    }

    private function guessTypeFromName(string $name): string
    {
        if (str_ends_with($name, 'Controller')) return 'controller';
        if (str_ends_with($name, 'Table')) return 'table';
        if (str_ends_with($name, 'Interface')) return 'interface';
        if (str_ends_with($name, 'Trait')) return 'trait';
        if (str_ends_with($name, 'Command')) return 'command';
        if (str_ends_with($name, 'Component')) return 'component';
        if (str_ends_with($name, 'Behavior')) return 'behavior';
        
        return 'class';
    }

    private function getShortName(string $fullName): string
    {
        $parts = explode('\\', $fullName);
        return end($parts);
    }

    private function getNamespace(string $fullName): ?string
    {
        $parts = explode('\\', $fullName);
        if (count($parts) > 1) {
            array_pop($parts);
            return implode('\\', $parts);
        }
        return null;
    }
}

