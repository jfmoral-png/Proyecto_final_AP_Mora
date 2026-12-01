<?php

use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$app = AppFactory::create();
$app->addBodyParsingMiddleware();

require __DIR__ . '/../app/global/conexion_db.php';

$cors = require __DIR__ . '/../app/Middlewares/cors.php';
$cors($app);

$routes = require __DIR__ . '/../app/presentation/Routers/endpoints.php';
$routes($app);

$app->addErrorMiddleware(true, true, true);
$app->run();
