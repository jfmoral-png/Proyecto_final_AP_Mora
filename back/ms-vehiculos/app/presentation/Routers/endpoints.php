<?php

use App\Presentation\Repositories\Vehiculos_Repositori;
use Slim\App;

return function (App $app) {
    $app->get('/vehiculos', [Vehiculos_Repositori::class, 'get_vehiculos']);
    $app->get('/vehiculos/{id}/estado', [Vehiculos_Repositori::class, 'esrado_vehiculo']);
    $app->post('/vehiculos', [Vehiculos_Repositori::class, 'create_vehiculo']);
    $app->put('/vehiculos/{id}', [Vehiculos_Repositori::class, 'update_vehiculo']);
    $app->patch('/vehiculos/{id}/estado', [Vehiculos_Repositori::class, 'changeStatus']);
    $app->delete('/vehiculos/{id}', [Vehiculos_Repositori::class, 'deleteVehiculo']);
};