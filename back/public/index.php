<?php

use Slim\Factory\AppFactory;

require __DIR__ . '/../ms-auth/vendor/autoload.php';

$app = AppFactory::create();
$app->setBasePath($_SERVER['SCRIPT_NAME']);
$app->addBodyParsingMiddleware();

require __DIR__ . '/../ms-auth/app/global/conexion_db.php';
$authRoutes = require __DIR__ . '/../ms-auth/app/presentation/Routers/endpoints.php';
$authRoutes($app);
$app->addErrorMiddleware(false, true, false);

$app->run();
