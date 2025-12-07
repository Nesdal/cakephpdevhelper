<?php

declare(strict_types=1);

namespace CodeExplorer\Controllers;

use CodeExplorer\Services\FileScanner;
use CodeExplorer\Services\ProjectManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class FileController
{
    private ProjectManager $projectManager;
    private FileScanner $scanner;

    public function __construct()
    {
        $this->projectManager = new ProjectManager();
        $this->scanner = new FileScanner();
    }

    public function listDirectory(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            $response->getBody()->write(json_encode([
                'error' => 'No project selected',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $path = $params['path'] ?? null;

        $items = $this->scanner->getDirectoryTree($path);

        $response->getBody()->write(json_encode([
            'success' => true,
            'path' => $path ?? '/',
            'items' => $items,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getFile(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            $response->getBody()->write(json_encode([
                'error' => 'No project selected',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $path = $params['path'] ?? null;

        if (!$path) {
            $response->getBody()->write(json_encode([
                'error' => 'File path is required',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $content = $this->scanner->getFileContent($path);

        if ($content === null) {
            $response->getBody()->write(json_encode([
                'error' => 'File not found or not readable',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        
        $response->getBody()->write(json_encode([
            'success' => true,
            'path' => $path,
            'name' => basename($path),
            'extension' => $extension,
            'content' => $content,
            'size' => strlen($content),
            'lines' => substr_count($content, "\n") + 1,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function searchFiles(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            $response->getBody()->write(json_encode([
                'error' => 'No project selected',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $directory = $params['directory'] ?? null;

        $files = $this->scanner->findPhpFiles($directory);

        $response->getBody()->write(json_encode([
            'success' => true,
            'directory' => $directory ?? '/',
            'files' => $files,
            'count' => count($files),
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }
}

