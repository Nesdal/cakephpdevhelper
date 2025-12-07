<?php

declare(strict_types=1);

namespace CodeExplorer\Services;

class ProjectManager
{
    private const CONFIG_FILE = __DIR__ . '/../../storage/project.json';
    
    private ?string $currentProject = null;

    public function __construct()
    {
        $this->loadProject();
    }

    public function setProject(string $path): bool
    {
        $realPath = realpath($path);
        if (!$realPath || !is_dir($realPath)) {
            return false;
        }

        $this->currentProject = $realPath;
        $this->saveProject();
        
        return true;
    }

    public function getProject(): ?string
    {
        return $this->currentProject;
    }

    public function hasProject(): bool
    {
        return $this->currentProject !== null && is_dir($this->currentProject);
    }

    public function clearProject(): void
    {
        $this->currentProject = null;
        $this->saveProject();
    }

    public function getProjectInfo(): array
    {
        if (!$this->hasProject()) {
            return [
                'hasProject' => false,
            ];
        }

        $path = $this->currentProject;
        
        return [
            'hasProject' => true,
            'path' => $path,
            'name' => basename($path),
            'isCakePHP' => $this->isCakePHPProject($path),
            'cakeVersion' => $this->getCakeVersion($path),
        ];
    }

    private function isCakePHPProject(string $path): bool
    {
        $composerFile = $path . '/composer.json';
        if (!file_exists($composerFile)) {
            return false;
        }

        $composer = json_decode(file_get_contents($composerFile), true);
        return isset($composer['require']['cakephp/cakephp']) || 
               isset($composer['require']['cakephp/app']);
    }

    private function getCakeVersion(string $path): ?string
    {
        $composerFile = $path . '/composer.json';
        if (!file_exists($composerFile)) {
            return null;
        }

        $composer = json_decode(file_get_contents($composerFile), true);
        
        return $composer['require']['cakephp/cakephp'] ?? 
               $composer['require']['cakephp/app'] ?? null;
    }

    private function loadProject(): void
    {
        if (file_exists(self::CONFIG_FILE)) {
            $data = json_decode(file_get_contents(self::CONFIG_FILE), true);
            if (isset($data['path']) && is_dir($data['path'])) {
                $this->currentProject = $data['path'];
            }
        }
    }

    private function saveProject(): void
    {
        $dir = dirname(self::CONFIG_FILE);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(self::CONFIG_FILE, json_encode([
            'path' => $this->currentProject,
            'updatedAt' => date('Y-m-d H:i:s'),
        ], JSON_PRETTY_PRINT));
    }
}

