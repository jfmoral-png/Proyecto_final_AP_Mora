<?php

use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$app = AppFactory::create();
$app->addBodyParsingMiddleware();

require __DIR__ . '/../app/global/conexion_db.php';

$cors = require __DIR__ . '/../app/Middlewares/cors.php';
$cors($app);

$app->add(function ($request, $handler) {
    if ($request->getMethod() === 'OPTIONS') {
        return $handler->handle($request);
    }

    $authorization = $request->getHeaderLine('Authorization');
    if (!str_starts_with($authorization, 'Bearer ') || trim(substr($authorization, 7)) === '') {
        $response = new \Slim\Psr7\Response();
        $response->getBody()->write(json_encode(['error' => 'Token requerido']));
        return $response
            ->withStatus(401)
            ->withHeader('Content-Type', 'application/json');
    }
    return $handler->handle($request);
});

$routes = require __DIR__ . '/../app/Presentation/Routers/endpoints.php';
$routes($app);

$app->addErrorMiddleware(true, true, true);
$app->run();
