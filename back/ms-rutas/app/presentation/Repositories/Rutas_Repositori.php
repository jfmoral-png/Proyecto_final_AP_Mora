<?php

namespace App\presentation\Repositories;

use App\Controllers\Rutas_Controller;
use App\Controllers\Programaciones_Controller;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Rutas_Repositori
{
    function create_ruta(Request $request, Response $response, array $args): Response
    {
        try {
            $data = $request->getParsedBody();
            $rutasController = new Rutas_Controller();
            $ruta = $rutasController->createRuta($data);
            $response->getBody()->write(json_encode($ruta));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }

    function get_rutas(Request $request, Response $response, array $args): Response
    {
        $rutasController = new Rutas_Controller();
        $params = $request->getQueryParams();
        $rutas = $rutasController->search($params['ciudad'] ?? null);
        $response->getBody()->write(json_encode($rutas));
        return $response->withHeader('Content-Type', 'application/json');
    }

    function update_ruta(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'];
        $data = $request->getParsedBody();
        $rutasController = new Rutas_Controller();
        try {
            $ruta = $rutasController->updateRuta($id, $data);
            $response->getBody()->write(json_encode($ruta ? $ruta : ['error' => 'Ruta no encontrada']));
            return $response
                ->withStatus($ruta ? 200 : 404)
                ->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }
    
    public function get_ruta(Request $request, Response $response, array $args): Response
    {
        $ruta = (new Rutas_Controller())->getRutaById($args['id']);
        $response->getBody()->write(json_encode($ruta ? $ruta : ['error' => 'Ruta no encontrada']));
        return $response
            ->withStatus($ruta ? 200 : 404)
            ->withHeader('Content-Type', 'application/json');
    }

    public function delete_ruta(Request $request, Response $response, array $args): Response
    {
        $deleted = (new Rutas_Controller())->deleteRuta($args['id']);
        $response->getBody()->write(json_encode(['message' => $deleted ? 'Ruta eliminada' : 'Ruta no encontrada']));
        return $response
            ->withStatus($deleted ? 200 : 404)
            ->withHeader('Content-Type', 'application/json');
    }

    public function programaciones(Request $request, Response $response, array $args): Response
    {
        $params = $request->getQueryParams();
        $rows = (new Programaciones_Controller())->all([
            'conductor' => $params['conductor'] ?? null,
            'vehiculo' => $params['vehiculo'] ?? null,
            'estado' => $params['estado'] ?? null,
            'fecha' => $params['fecha'] ?? null,
        ]);
        $response->getBody()->write(json_encode($rows));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function programacion(Request $request, Response $response, array $args): Response
    {
        $row = (new Programaciones_Controller())->getById($args['id']);
        $response->getBody()->write(json_encode($row ? $row : ['error' => 'Programacion no encontrada']));
        return $response
            ->withStatus($row ? 200 : 404)
            ->withHeader('Content-Type', 'application/json');
    }

    public function crear_programacion(Request $request, Response $response, array $args): Response
    {
        try {
            $row = (new Programaciones_Controller())->create($request->getParsedBody() ?? []);
            $response->getBody()->write(json_encode($row));
            return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }

    public function reprogramar(Request $request, Response $response, array $args): Response
    {
        try {
            $row = (new Programaciones_Controller())->update($args['id'], $request->getParsedBody() ?? []);
            $response->getBody()->write(json_encode($row ? $row : ['error' => 'Programacion no encontrada']));
            return $response
                ->withStatus($row ? 200 : 404)
                ->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }

    public function eliminar_programacion(Request $request, Response $response, array $args): Response
    {
        $deleted = (new Programaciones_Controller())->delete($args['id']);
        $response->getBody()->write(json_encode(['message' => $deleted ? 'Programacion eliminada' : 'Programacion no encontrada']));
        return $response
            ->withStatus($deleted ? 200 : 404)
            ->withHeader('Content-Type', 'application/json');
    }

    
}