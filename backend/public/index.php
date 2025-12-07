<?php

declare(strict_types=1);

use CodeExplorer\Middleware\CorsMiddleware;
use CodeExplorer\Middleware\JsonBodyParserMiddleware;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$app = AppFactory::create();

// Add middleware
$app->add(new JsonBodyParserMiddleware());
$app->add(new CorsMiddleware());
$app->addErrorMiddleware(true, true, true);

// Load routes
require __DIR__ . '/../config/routes.php';

$app->run();

