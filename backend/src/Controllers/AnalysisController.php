<?php

declare(strict_types=1);

namespace CodeExplorer\Controllers;

use CodeExplorer\Services\ASTParser;
use CodeExplorer\Services\DependencyMapper;
use CodeExplorer\Services\FileScanner;
use CodeExplorer\Services\FlowchartGenerator;
use CodeExplorer\Services\ProjectManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AnalysisController
{
    private ProjectManager $projectManager;
    private FileScanner $scanner;
    private ASTParser $parser;
    private FlowchartGenerator $flowchartGenerator;
    private DependencyMapper $dependencyMapper;

    public function __construct()
    {
        $this->projectManager = new ProjectManager();
        $this->scanner = new FileScanner();
        $this->parser = new ASTParser();
        $this->flowchartGenerator = new FlowchartGenerator($this->parser);
        $this->dependencyMapper = new DependencyMapper($this->parser, $this->scanner);
    }

    public function parseFile(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $path = $params['path'] ?? null;

        if (!$path) {
            return $this->errorResponse($response, 'File path is required', 400);
        }

        $content = $this->scanner->getFileContent($path);
        if ($content === null) {
            return $this->errorResponse($response, 'File not found', 404);
        }

        $structure = $this->parser->parseFile($content);
        
        if ($structure === null) {
            return $this->errorResponse($response, 'Failed to parse file', 500);
        }

        $response->getBody()->write(json_encode([
            'success' => true,
            'path' => $path,
            'structure' => $structure,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getMethodFlowchart(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $path = $params['path'] ?? null;
        $method = $params['method'] ?? null;

        if (!$path) {
            return $this->errorResponse($response, 'File path is required', 400);
        }

        $content = $this->scanner->getFileContent($path);
        if ($content === null) {
            return $this->errorResponse($response, 'File not found', 404);
        }

        if ($method) {
            $mermaid = $this->flowchartGenerator->generateMethodFlowchart($content, $method);
        } else {
            $mermaid = $this->flowchartGenerator->generateClassFlowchart($content);
        }

        $response->getBody()->write(json_encode([
            'success' => true,
            'path' => $path,
            'method' => $method,
            'mermaid' => $mermaid,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getControllerFlowchart(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $path = $params['path'] ?? null;

        if (!$path) {
            return $this->errorResponse($response, 'File path is required', 400);
        }

        $content = $this->scanner->getFileContent($path);
        if ($content === null) {
            return $this->errorResponse($response, 'File not found', 404);
        }

        $mermaid = $this->flowchartGenerator->generateControllerFlowchart($content);

        $response->getBody()->write(json_encode([
            'success' => true,
            'path' => $path,
            'mermaid' => $mermaid,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getFileDependencies(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $path = $params['path'] ?? null;

        if (!$path) {
            return $this->errorResponse($response, 'File path is required', 400);
        }

        $content = $this->scanner->getFileContent($path);
        if ($content === null) {
            return $this->errorResponse($response, 'File not found', 404);
        }

        $dependencies = $this->dependencyMapper->analyzeFileDependencies($content, $path);

        $response->getBody()->write(json_encode([
            'success' => true,
            'path' => $path,
            'dependencies' => $dependencies,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getProjectDependencies(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $directory = $params['directory'] ?? 'src';

        $dependencies = $this->dependencyMapper->buildProjectDependencyGraph($directory);

        $response->getBody()->write(json_encode([
            'success' => true,
            'directory' => $directory,
            'graph' => $dependencies,
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function getClassDependencies(Request $request, Response $response): Response
    {
        if (!$this->projectManager->hasProject()) {
            return $this->errorResponse($response, 'No project selected', 400);
        }

        $this->scanner->setProjectPath($this->projectManager->getProject());
        
        $params = $request->getQueryParams();
        $className = $params['class'] ?? null;

        if (!$className) {
            return $this->errorResponse($response, 'Class name is required', 400);
        }

        $dependencies = $this->dependencyMapper->getClassDependencies($className);

        $response->getBody()->write(json_encode([
            'success' => true,
            'class' => $className,
            'dependencies' => $dependencies,
        ]));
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

