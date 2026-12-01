<?php

use App\presentation\Repositories\Rutas_Repositori;
use Slim\App;

return function (App $app) {
    $app->get('/rutas', [Rutas_Repositori::class, 'get_rutas']);
    $app->get('/rutas/{id}', [Rutas_Repositori::class, 'get_ruta']);
    $app->post('/rutas', [Rutas_Repositori::class, 'create_ruta']);
    $app->put('/rutas/{id}', [Rutas_Repositori::class, 'update_ruta']);
    $app->delete('/rutas/{id}', [Rutas_Repositori::class, 'delete_ruta']);

    $app->get('/programaciones', [Rutas_Repositori::class, 'programaciones']);
    $app->get('/programaciones/{id}', [Rutas_Repositori::class, 'programacion']);
    $app->post('/programaciones', [Rutas_Repositori::class, 'crear_programacion']);
    $app->put('/programaciones/{id}', [Rutas_Repositori::class, 'reprogramar']);
    $app->delete('/programaciones/{id}', [Rutas_Repositori::class, 'eliminar_programacion']);
};