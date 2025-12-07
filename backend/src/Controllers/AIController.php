<?php

declare(strict_types=1);

namespace CodeExplorer\Controllers;

use CodeExplorer\Services\FileScanner;
use CodeExplorer\Services\OllamaService;
use CodeExplorer\Services\ProjectManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AIController
{
    private ProjectManager $projectManager;
    private FileScanner $scanner;
    private OllamaService $ollama;

    public function __construct()
    {
        $this->projectManager = new ProjectManager();
        $this->scanner = new FileScanner();
        $this->ollama = new OllamaService();
    }

    public function getStatus(Request $request, Response $response): Response
    {
        $available = $this->ollama->isAvailable();
        $models = $available ? $this->ollama->getAvailableModels() : [];

        $response->getBody()->write(json_encode([
            'available' => $available,
            'endpoint' => 'http://localhost:11434',
            'models' => $models,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function explain(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $data = $request->getParsedBody();
        $path = $data['path'] ?? null;
        $method = $data['method'] ?? null;
        $model = $data['model'] ?? null;
        $code = $data['code'] ?? null;

        if (!$path && !$code) {
            return $this->errorResponse($response, 'File path or code is required', 400);
        }

        // Get code from file if not provided directly
        if (!$code && $path) {
            $code = $this->scanner->getFileContent($path);
            if ($code === null) {
                return $this->errorResponse($response, 'File not found', 404);
            }
        }

        // Set model if specified
        if ($model) {
            $this->ollama->setModel($model);
        }

        // Check if Ollama is available
        if (!$this->ollama->isAvailable()) {
            return $this->errorResponse($response, 'Ollama is not available. Make sure it is running on localhost:11434', 503);
        }

        $result = $this->ollama->explainCode($code, $path ?? 'inline-code', $method);

        $response->getBody()->write(json_encode($result));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function suggestRefactoring(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $data = $request->getParsedBody();
        $path = $data['path'] ?? null;
        $model = $data['model'] ?? null;
        $code = $data['code'] ?? null;

        if (!$path && !$code) {
            return $this->errorResponse($response, 'File path or code is required', 400);
        }

        if (!$code && $path) {
            $code = $this->scanner->getFileContent($path);
            if ($code === null) {
                return $this->errorResponse($response, 'File not found', 404);
            }
        }

        if ($model) {
            $this->ollama->setModel($model);
        }

        if (!$this->ollama->isAvailable()) {
            return $this->errorResponse($response, 'Ollama is not available', 503);
        }

        $result = $this->ollama->suggestRefactoring($code, $path ?? 'inline-code');

        $response->getBody()->write(json_encode($result));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function analyzeRisks(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $data = $request->getParsedBody();
        $path = $data['path'] ?? null;
        $model = $data['model'] ?? null;
        $code = $data['code'] ?? null;

        if (!$path && !$code) {
            return $this->errorResponse($response, 'File path or code is required', 400);
        }

        if (!$code && $path) {
            $code = $this->scanner->getFileContent($path);
            if ($code === null) {
                return $this->errorResponse($response, 'File not found', 404);
            }
        }

        if ($model) {
            $this->ollama->setModel($model);
        }

        if (!$this->ollama->isAvailable()) {
            return $this->errorResponse($response, 'Ollama is not available', 503);
        }

        $result = $this->ollama->analyzeRisks($code, $path ?? 'inline-code');

        $response->getBody()->write(json_encode($result));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function fullAnalysis(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $data = $request->getParsedBody();
        $path = $data['path'] ?? null;
        $method = $data['method'] ?? null;
        $model = $data['model'] ?? null;
        $code = $data['code'] ?? null;

        if (!$path && !$code) {
            return $this->errorResponse($response, 'File path or code is required', 400);
        }

        if (!$code && $path) {
            $code = $this->scanner->getFileContent($path);
            if ($code === null) {
                return $this->errorResponse($response, 'File not found', 404);
            }
        }

        if ($model) {
            $this->ollama->setModel($model);
        }

        if (!$this->ollama->isAvailable()) {
            return $this->errorResponse($response, 'Ollama is not available', 503);
        }

        $result = $this->ollama->fullAnalysis($code, $path ?? 'inline-code', $method);

        $response->getBody()->write(json_encode($result));
        return $response->withHeader('Content-Type', 'application/json');
    }

    private function errorResponse(Response $response, string $message, int $status): Response
    {
        $response->getBody()->write(json_encode([
            'success' => false,
            'error' => $message,
        ]));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}

