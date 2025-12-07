<?php

declare(strict_types=1);

namespace CodeExplorer\Controllers;

use CodeExplorer\Services\FileScanner;
use CodeExplorer\Services\ProjectManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ProjectController
{
    private ProjectManager $projectManager;
    private FileScanner $scanner;

    public function __construct()
    {
        $this->projectManager = new ProjectManager();
        $this->scanner = new FileScanner();
    }

    public function getStatus(Request $request, Response $response): Response
    {
        $info = $this->projectManager->getProjectInfo();
        
        $response->getBody()->write(json_encode($info));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function setProject(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $path = $data['path'] ?? null;

        if (!$path) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Path is required',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        // Validate the path
        $validation = $this->scanner->validateProjectPath($path);
        
        if (!$validation['valid']) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'errors' => $validation['errors'],
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        // Set the project
        $success = $this->projectManager->setProject($path);
        
        if (!$success) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => 'Failed to set project path',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }

        $response->getBody()->write(json_encode([
            'success' => true,
            'project' => $this->projectManager->getProjectInfo(),
            'isCakePHP' => $validation['isCakePHP'],
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function validatePath(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $path = $data['path'] ?? null;

        if (!$path) {
            $response->getBody()->write(json_encode([
                'valid' => false,
                'error' => 'Path is required',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $validation = $this->scanner->validateProjectPath($path);
        
        $response->getBody()->write(json_encode($validation));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function clearProject(Request $request, Response $response): Response
    {
        $this->projectManager->clearProject();
        
        $response->getBody()->write(json_encode([
            'success' => true,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getCakePHPClasses(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            $response->getBody()->write(json_encode([
                'error' => 'No project selected',
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        $classes = $this->scanner->findCakePHPClasses();

        $response->getBody()->write(json_encode([
            'success' => true,
            'classes' => $classes,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }
}

