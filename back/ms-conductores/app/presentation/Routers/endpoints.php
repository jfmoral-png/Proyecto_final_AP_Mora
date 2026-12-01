<?php

use App\Presentation\Repositories\Conductores_Repositori;
use Slim\App;

return function (App $app) {
    $app->get('/conductores', [Conductores_Repositori::class, 'all']);
    $app->get('/conductores/{id}', [Conductores_Repositori::class, 'getById']);
    $app->post('/conductores', [Conductores_Repositori::class, 'create']);
    $app->put('/conductores/{id}', [Conductores_Repositori::class, 'update']);
    $app->patch('/conductores/{id}/estado', [Conductores_Repositori::class, 'changeStatus']);
    $app->delete('/conductores/{id}', [Conductores_Repositori::class, 'delete']);
};