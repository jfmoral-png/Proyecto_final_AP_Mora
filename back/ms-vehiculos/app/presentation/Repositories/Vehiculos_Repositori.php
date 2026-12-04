<?php

namespace App\Presentation\Repositories;

use App\Controllers\Vehiculos_Controller;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Vehiculos_Repositori
{
    public function create_vehiculo(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $request->getParsedBody();
            $controller = new Vehiculos_Controller();
            $vehiculo = $controller->createVehiculo($data);
            $response->getBody()->write(json_encode($vehiculo));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }

    public function get_vehiculos(Request $request, Response $response, array $args): Response
    {
        $controller = new Vehiculos_Controller();
        $params = $request->getQueryParams();
        $vehiculos = $controller->search(
            $params['placa'] ?? null,
            $params['estado'] ?? null,
            $params['tipo'] ?? null
        );
        $response->getBody()->write(json_encode($vehiculos));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function update_vehiculo(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'];
        $data = $request->getParsedBody();
        $controller = new Vehiculos_Controller();
        try {
            $vehiculo = $controller->updateVehiculo($id, $data);
            $response->getBody()->write(json_encode($vehiculo ? $vehiculo : ['error' => 'Vehículo no encontrado']));
            return $response
                ->withStatus($vehiculo ? 200 : 404)
                ->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }

    public function esrado_vehiculo(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'];
        $controller = new Vehiculos_Controller();
        $vehiculo = $controller->getVehiculoById($id);

        if ($vehiculo) {
            $response->getBody()->write(json_encode(['estado' => $vehiculo->estado]));
            return $response->withHeader('Content-Type', 'application/json');
        } else {
            $response->getBody()->write(json_encode(['error' => 'Vehículo no encontrado']));
            return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
        }
    }

    public function changeStatus(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody();
        $controller = new Vehiculos_Controller();
        try {
            $vehiculo = $controller->changeStatus($args['id'], $data['estado'] ?? '');
            $response->getBody()->write(json_encode($vehiculo ? [
                'message' => 'Estado del vehículo actualizado.',
                'vehiculo' => $vehiculo,
            ] : ['error' => 'No se encontró el vehículo que quieres actualizar.']));
            return $response
                ->withStatus($vehiculo ? 200 : 404)
                ->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }

    public function deleteVehiculo(Request $request, Response $response, array $args): Response
    {
        $controller = new Vehiculos_Controller();
        $deleted = $controller->deleteVehiculo($args['id']);
        $response->getBody()->write(json_encode(['message' => $deleted ? 'Vehículo eliminado.' : 'No se encontró el vehículo que quieres eliminar.']));
        return $response
            ->withStatus($deleted ? 200 : 404)
            ->withHeader('Content-Type', 'application/json');
    }

}
