<?php

declare(strict_types=1);

use CodeExplorer\Controllers\AIController;
use CodeExplorer\Controllers\AnalysisController;
use CodeExplorer\Controllers\FileController;
use CodeExplorer\Controllers\ProjectController;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/** @var App $app */

// Health check
$app->get('/health', function ($request, $response) {
    $response->getBody()->write(json_encode([
        'status' => 'ok',
        'timestamp' => date('Y-m-d H:i:s'),
        'version' => '1.0.0',
    ]));
    return $response->withHeader('Content-Type', 'application/json');
});

// Project routes
$app->group('/api/project', function (RouteCollectorProxy $group) {
    $group->get('', [ProjectController::class, 'getStatus']);
    $group->post('', [ProjectController::class, 'setProject']);
    $group->delete('', [ProjectController::class, 'clearProject']);
    $group->post('/validate', [ProjectController::class, 'validatePath']);
    $group->get('/classes', [ProjectController::class, 'getCakePHPClasses']);
});

// File routes
$app->group('/api/files', function (RouteCollectorProxy $group) {
    $group->get('/list', [FileController::class, 'listDirectory']);
    $group->get('/content', [FileController::class, 'getFile']);
    $group->get('/search', [FileController::class, 'searchFiles']);
});

// Analysis routes
$app->group('/api/analysis', function (RouteCollectorProxy $group) {
    $group->get('/parse', [AnalysisController::class, 'parseFile']);
    $group->get('/flowchart/method', [AnalysisController::class, 'getMethodFlowchart']);
    $group->get('/flowchart/controller', [AnalysisController::class, 'getControllerFlowchart']);
    $group->get('/dependencies/file', [AnalysisController::class, 'getFileDependencies']);
    $group->get('/dependencies/project', [AnalysisController::class, 'getProjectDependencies']);
    $group->get('/dependencies/class', [AnalysisController::class, 'getClassDependencies']);
});

// AI routes
$app->group('/api/ai', function (RouteCollectorProxy $group) {
    $group->get('/status', [AIController::class, 'getStatus']);
    $group->post('/explain', [AIController::class, 'explain']);
    $group->post('/refactor', [AIController::class, 'suggestRefactoring']);
    $group->post('/risks', [AIController::class, 'analyzeRisks']);
    $group->post('/analyze', [AIController::class, 'fullAnalysis']);
});

// Handle OPTIONS requests for CORS
$app->options('/{routes:.+}', function ($request, $response) {
    return $response;
});

