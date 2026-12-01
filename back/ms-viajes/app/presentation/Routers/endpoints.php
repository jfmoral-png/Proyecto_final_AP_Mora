<?php

use App\Presentation\Repositories\Viajes_Repositori;
use Slim\App;

return function (App $app) {
    $app->get('/viajes', [Viajes_Repositori::class, 'all']);
    $app->get('/viajes/{id}/historial', [Viajes_Repositori::class, 'history']);
    $app->post('/viajes/{id}/iniciar', [Viajes_Repositori::class, 'start']);
    $app->patch('/viajes/{id}/estado', [Viajes_Repositori::class, 'updateState']);
    $app->post('/viajes/{id}/novedades', [Viajes_Repositori::class, 'novelty']);
    $app->post('/viajes/{id}/finalizar', [Viajes_Repositori::class, 'finish']);
};