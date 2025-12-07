<?php

declare(strict_types=1);

namespace CodeExplorer\Services;

use Symfony\Component\Finder\Finder;

class FileScanner
{
    private string $projectPath = '';

    public function setProjectPath(string $path): void
    {
        $this->projectPath = rtrim($path, '/');
    }

    public function getProjectPath(): string
    {
        return $this->projectPath;
    }

    public function validateProjectPath(string $path): array
    {
        $errors = [];

        if (!is_dir($path)) {
            $errors[] = 'Path does not exist or is not a directory';
            return ['valid' => false, 'errors' => $errors];
        }

        if (!is_readable($path)) {
            $errors[] = 'Path is not readable';
            return ['valid' => false, 'errors' => $errors];
        }

        // Check for CakePHP indicators
        $isCakePHP = false;
        $cakeIndicators = [
            'config/app.php',
            'config/bootstrap.php',
            'src/Controller',
            'src/Model',
            'templates',
        ];

        foreach ($cakeIndicators as $indicator) {
            if (file_exists($path . '/' . $indicator)) {
                $isCakePHP = true;
                break;
            }
        }

        // Also check composer.json for cakephp dependency
        $composerFile = $path . '/composer.json';
        if (file_exists($composerFile)) {
            $composer = json_decode(file_get_contents($composerFile), true);
            if (isset($composer['require']['cakephp/cakephp']) || 
                isset($composer['require']['cakephp/app'])) {
                $isCakePHP = true;
            }
        }

        return [
            'valid' => true,
            'isCakePHP' => $isCakePHP,
            'path' => realpath($path),
            'errors' => $errors
        ];
    }

    public function getDirectoryTree(?string $subPath = null): array
    {
        $basePath = $this->projectPath;
        if ($subPath) {
            $basePath = $this->projectPath . '/' . ltrim($subPath, '/');
        }

        if (!is_dir($basePath)) {
            return [];
        }

        $items = [];
        $entries = scandir($basePath);

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            // Skip common non-essential directories
            if (in_array($entry, ['vendor', 'node_modules', '.git', '.idea', 'tmp', 'logs', 'cache'])) {
                continue;
            }

            $fullPath = $basePath . '/' . $entry;
            $relativePath = $subPath ? $subPath . '/' . $entry : $entry;

            $item = [
                'name' => $entry,
                'path' => $relativePath,
                'type' => is_dir($fullPath) ? 'directory' : 'file',
            ];

            if (is_file($fullPath)) {
                $item['extension'] = pathinfo($entry, PATHINFO_EXTENSION);
                $item['size'] = filesize($fullPath);
            }

            $items[] = $item;
        }

        // Sort: directories first, then files, alphabetically
        usort($items, function ($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'directory' ? -1 : 1;
            }
            return strcasecmp($a['name'], $b['name']);
        });

        return $items;
    }

    public function getFileContent(string $relativePath): ?string
    {
        $fullPath = $this->projectPath . '/' . ltrim($relativePath, '/');
        
        // Security: ensure path is within project
        $realPath = realpath($fullPath);
        $realProjectPath = realpath($this->projectPath);
        
        if (!$realPath || !str_starts_with($realPath, $realProjectPath)) {
            return null;
        }

        if (!is_file($realPath) || !is_readable($realPath)) {
            return null;
        }

        return file_get_contents($realPath);
    }

    public function findPhpFiles(?string $directory = null): array
    {
        $searchPath = $this->projectPath;
        if ($directory) {
            $searchPath .= '/' . ltrim($directory, '/');
        }

        if (!is_dir($searchPath)) {
            return [];
        }

        $finder = new Finder();
        $finder->files()
            ->in($searchPath)
            ->name('*.php')
            ->exclude(['vendor', 'node_modules', 'tmp', 'logs', 'cache', 'tests'])
            ->sortByName();

        $files = [];
        foreach ($finder as $file) {
            $files[] = [
                'path' => str_replace($this->projectPath . '/', '', $file->getRealPath()),
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
            ];
        }

        return $files;
    }

    public function findCakePHPClasses(): array
    {
        $classes = [
            'controllers' => [],
            'tables' => [],
            'entities' => [],
            'commands' => [],
            'components' => [],
            'behaviors' => [],
            'helpers' => [],
            'middleware' => [],
        ];

        // Find Controllers
        $controllerPath = $this->projectPath . '/src/Controller';
        if (is_dir($controllerPath)) {
            $classes['controllers'] = $this->findPhpFiles('src/Controller');
        }

        // Find Tables
        $tablePath = $this->projectPath . '/src/Model/Table';
        if (is_dir($tablePath)) {
            $classes['tables'] = $this->findPhpFiles('src/Model/Table');
        }

        // Find Entities
        $entityPath = $this->projectPath . '/src/Model/Entity';
        if (is_dir($entityPath)) {
            $classes['entities'] = $this->findPhpFiles('src/Model/Entity');
        }

        // Find Commands
        $commandPath = $this->projectPath . '/src/Command';
        if (is_dir($commandPath)) {
            $classes['commands'] = $this->findPhpFiles('src/Command');
        }

        // Find Components
        $componentPath = $this->projectPath . '/src/Controller/Component';
        if (is_dir($componentPath)) {
            $classes['components'] = $this->findPhpFiles('src/Controller/Component');
        }

        // Find Behaviors
        $behaviorPath = $this->projectPath . '/src/Model/Behavior';
        if (is_dir($behaviorPath)) {
            $classes['behaviors'] = $this->findPhpFiles('src/Model/Behavior');
        }

        // Find Helpers
        $helperPath = $this->projectPath . '/src/View/Helper';
        if (is_dir($helperPath)) {
            $classes['helpers'] = $this->findPhpFiles('src/View/Helper');
        }

        // Find Middleware
        $middlewarePath = $this->projectPath . '/src/Middleware';
        if (is_dir($middlewarePath)) {
            $classes['middleware'] = $this->findPhpFiles('src/Middleware');
        }

        return $classes;
    }
}

