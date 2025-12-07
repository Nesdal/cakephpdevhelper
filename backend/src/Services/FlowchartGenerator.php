<?php

declare(strict_types=1);

namespace CodeExplorer\Services;

class FlowchartGenerator
{
    private ASTParser $parser;

    public function __construct(ASTParser $parser)
    {
        $this->parser = $parser;
    }

    public function generateMethodFlowchart(string $code, string $methodName): string
    {
        $flow = $this->parser->getMethodAST($code, $methodName);
        
        if (!$flow || empty($flow['nodes'])) {
            return $this->generateEmptyFlowchart($methodName);
        }

        return $this->convertToMermaid($flow);
    }

    public function generateClassFlowchart(string $code): string
    {
        $structure = $this->parser->parseFile($code);
        
        if (!$structure || empty($structure['classes'])) {
            return "flowchart TD\n    A[No class found]";
        }

        $mermaid = "flowchart TD\n";
        $mermaid .= "    classDef classNode fill:#8b5cf6,stroke:#7c3aed,color:white\n";
        $mermaid .= "    classDef interfaceNode fill:#10b981,stroke:#059669,color:white\n";
        $mermaid .= "    classDef traitNode fill:#f59e0b,stroke:#d97706,color:white\n";
        $mermaid .= "    classDef methodPublic fill:#3b82f6,stroke:#2563eb,color:white\n";
        $mermaid .= "    classDef methodProtected fill:#eab308,stroke:#ca8a04,color:black\n";
        $mermaid .= "    classDef methodPrivate fill:#ef4444,stroke:#dc2626,color:white\n";
        
        foreach ($structure['classes'] as $class) {
            $classId = $this->sanitizeId($class['name']);
            $mermaid .= "    {$classId}[\"CLASS: {$class['name']}\"]:::classNode\n";
            
            // Add extends
            if ($class['extends']) {
                $parentId = $this->sanitizeId($class['extends']);
                $mermaid .= "    {$parentId}[\"CLASS: {$class['extends']}\"]:::classNode\n";
                $mermaid .= "    {$classId} -->|extends| {$parentId}\n";
            }
            
            // Add implements
            foreach ($class['implements'] as $interface) {
                $interfaceId = $this->sanitizeId($interface);
                $mermaid .= "    {$interfaceId}([\"INTERFACE: {$interface}\"]):::interfaceNode\n";
                $mermaid .= "    {$classId} -.->|implements| {$interfaceId}\n";
            }
            
            // Add traits
            foreach ($class['traits'] as $trait) {
                $traitId = $this->sanitizeId($trait);
                $mermaid .= "    {$traitId}{{\"TRAIT: {$trait}\"}}:::traitNode\n";
                $mermaid .= "    {$classId} -->|uses| {$traitId}\n";
            }
            
            // Group methods
            if (!empty($class['methods'])) {
                $mermaid .= "    subgraph {$classId}_methods[\"Methods\"]\n";
                $mermaid .= "        direction LR\n";
                foreach ($class['methods'] as $method) {
                    $methodId = $this->sanitizeId($class['name'] . '_' . $method['name']);
                    $visibility = strtoupper(substr($method['visibility'], 0, 3));
                    $styleClass = $this->getVisibilityClass($method['visibility']);
                    $mermaid .= "        {$methodId}[\"{$visibility}: {$method['name']}\"]:::{$styleClass}\n";
                }
                $mermaid .= "    end\n";
                $mermaid .= "    {$classId} --- {$classId}_methods\n";
            }
        }

        return $mermaid;
    }

    public function generateControllerFlowchart(string $code): string
    {
        $structure = $this->parser->parseFile($code);
        
        if (!$structure || empty($structure['classes'])) {
            return "flowchart TD\n    A[No controller found]";
        }

        $mermaid = "flowchart LR\n";
        $mermaid .= "    classDef request fill:#10b981,stroke:#059669,color:white\n";
        $mermaid .= "    classDef action fill:#3b82f6,stroke:#2563eb,color:white\n";
        
        foreach ($structure['classes'] as $class) {
            $classId = $this->sanitizeId($class['name']);
            
            // Controller box
            $mermaid .= "    subgraph {$classId}[\"{$class['name']}\"]\n";
            $mermaid .= "        direction TB\n";
            
            // Add action methods
            $actions = array_filter($class['methods'], function($m) {
                return $m['visibility'] === 'public' && 
                       !str_starts_with($m['name'], '_') &&
                       !in_array($m['name'], ['initialize', 'beforeFilter', 'afterFilter', 'beforeRender']);
            });
            
            foreach ($actions as $method) {
                $methodId = $this->sanitizeId($classId . '_' . $method['name']);
                $mermaid .= "        {$methodId}([\"{$method['name']}\"]):::action\n";
            }
            
            $mermaid .= "    end\n";
            
            // Show request flow for each action
            $mermaid .= "    Request((\"HTTP Request\")):::request\n";
            foreach ($actions as $method) {
                $methodId = $this->sanitizeId($classId . '_' . $method['name']);
                $mermaid .= "    Request -->|/{$this->toRoute($method['name'])}| {$methodId}\n";
            }
        }

        return $mermaid;
    }

    private function convertToMermaid(array $flow): string
    {
        $mermaid = "flowchart TD\n";
        
        // Define node styles
        $mermaid .= "    classDef startEnd fill:#10b981,stroke:#059669,color:white\n";
        $mermaid .= "    classDef condition fill:#f59e0b,stroke:#d97706,color:white\n";
        $mermaid .= "    classDef loop fill:#8b5cf6,stroke:#7c3aed,color:white\n";
        $mermaid .= "    classDef returnNode fill:#ef4444,stroke:#dc2626,color:white\n";
        $mermaid .= "    classDef statement fill:#3b82f6,stroke:#2563eb,color:white\n";
        $mermaid .= "    classDef exception fill:#ec4899,stroke:#db2777,color:white\n";
        
        // Add nodes
        foreach ($flow['nodes'] as $node) {
            $label = $this->escapeMermaidLabel($node['label']);
            $nodeId = 'N' . $node['id'];
            
            switch ($node['type']) {
                case 'start':
                    $mermaid .= "    {$nodeId}([\"START: {$label}\"]):::startEnd\n";
                    break;
                case 'end':
                    $mermaid .= "    {$nodeId}([\"END\"]):::startEnd\n";
                    break;
                case 'condition':
                    $mermaid .= "    {$nodeId}{{\"{$label}\"}}:::condition\n";
                    break;
                case 'loop':
                    $mermaid .= "    {$nodeId}[[\"{$label}\"]]:::loop\n";
                    break;
                case 'return':
                    $mermaid .= "    {$nodeId}[\"{$label}\"]:::returnNode\n";
                    break;
                case 'exception':
                case 'throw':
                    $mermaid .= "    {$nodeId}[\"THROW: {$label}\"]:::exception\n";
                    break;
                case 'try':
                    $mermaid .= "    {$nodeId}[\"TRY\"]:::statement\n";
                    break;
                case 'catch':
                    $mermaid .= "    {$nodeId}[\"CATCH: {$label}\"]:::exception\n";
                    break;
                default:
                    $mermaid .= "    {$nodeId}[\"{$label}\"]:::statement\n";
            }
        }
        
        // Add edges
        foreach ($flow['edges'] as $edge) {
            $from = 'N' . $edge['from'];
            $to = 'N' . $edge['to'];
            $label = isset($edge['label']) ? "|{$edge['label']}|" : '';
            $mermaid .= "    {$from} -->{$label} {$to}\n";
        }

        return $mermaid;
    }

    private function generateEmptyFlowchart(string $methodName): string
    {
        return <<<MERMAID
flowchart TD
    classDef startEnd fill:#10b981,stroke:#059669,color:white
    A(["START: {$methodName}"]):::startEnd
    B(["END"]):::startEnd
    A --> B
MERMAID;
    }

    private function sanitizeId(string $id): string
    {
        return preg_replace('/[^a-zA-Z0-9_]/', '_', $id);
    }

    private function escapeMermaidLabel(string $label): string
    {
        // Escape special Mermaid characters
        $label = str_replace(['#', '"', '<', '>', '{', '}', '|', '(', ')', '[', ']'], 
                            ['&#35;', '\'', '&lt;', '&gt;', '&#123;', '&#125;', '&#124;', '&#40;', '&#41;', '&#91;', '&#93;'], 
                            $label);
        return $label;
    }

    private function getVisibilityClass(string $visibility): string
    {
        return match ($visibility) {
            'public' => 'methodPublic',
            'protected' => 'methodProtected',
            'private' => 'methodPrivate',
            default => 'methodPublic',
        };
    }

    private function toRoute(string $methodName): string
    {
        // Convert camelCase to kebab-case for route display
        return strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $methodName));
    }
}
