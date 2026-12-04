<?php

namespace App\Presentation\Repositories;

use App\Controllers\Conductores_Controller;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Conductores_Repositori
{
    function all(Request $request, Response $response, $args): Response
    {
        $controller = new Conductores_Controller();
        $params = $request->getQueryParams();
        $rows = $controller->search(
            $params['documento'] ?? null,
            $params['licencia'] ?? null,
            $params['estado'] ?? null
        );
        $response->getBody()->write(json_encode($rows));
        return $response->withHeader("Content-Type", "application/json");
    }

    function create(Request $request, Response $response, $args): Response
    {
        $controller = new Conductores_Controller();
        $data = json_decode($request->getBody(), true);
        $nombre = $data['nombre'] ?? '';
        $apellido = $data['apellido'] ?? '';
        $documento = $data['documento'] ?? '';
        $telefono = $data['telefono'] ?? '';
        $correo = $data['correo'] ?? '';
        $numero_licencia = $data['numero_licencia'] ?? '';
        $categoria_licencia = $data['categoria_licencia'] ?? '';
        $fecha_vencimiento_licencia = $data['fecha_vencimiento_licencia'] ?? '';

        try {
            $conductor = $controller->createConductor([
                'nombres' => $nombre,
                'apellidos' => $apellido,
                'documento' => $documento,
                'telefono' => $telefono,
                'correo' => $correo,
                'numero_licencia' => $numero_licencia,
                'categoria_licencia' => $categoria_licencia,
                'fecha_vencimiento_licencia' => $fecha_vencimiento_licencia,
                'estado' => $data['estado'] ?? 'disponible',
            ]);
            if ($conductor) {
                $response->getBody()->write(json_encode(['message' => 'Conductor creado exitosamente', 'conductor' => $conductor]));
                return $response->withHeader("Content-Type", "application/json");
            } else {
                $response->getBody()->write(json_encode(['message' => 'Error al crear el conductor']));
                return $response->withStatus(400)->withHeader("Content-Type", "application/json");
            }
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader("Content-Type", "application/json");
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['message' => 'Error: ' . $e->getMessage()]));
            return $response->withStatus(500)->withHeader("Content-Type", "application/json");
        }
    }

    function getById(Request $request, Response $response, $args): Response
    {
        $controller = new Conductores_Controller();
        $id = $args['id'] ?? null;

        if ($id === null) {
            $response->getBody()->write(json_encode(['message' => 'ID del conductor no proporcionado']));
            return $response->withStatus(400)->withHeader("Content-Type", "application/json");
        }

        try {
            $conductor = $controller->getConductorById($id);
            if ($conductor) {
                $response->getBody()->write(json_encode(['conductor' => $conductor]));
                return $response->withHeader("Content-Type", "application/json");
            } else {
                $response->getBody()->write(json_encode(['message' => 'Conductor no encontrado']));
                return $response->withStatus(404)->withHeader("Content-Type", "application/json");
            }
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['message' => 'Error: ' . $e->getMessage()]));
            return $response->withStatus(500)->withHeader("Content-Type", "application/json");
        }
    }
    
    function update(Request $request, Response $response, $args): Response
    {
        $controller = new Conductores_Controller();
        $id = $args['id'] ?? null;
        $data = json_decode($request->getBody(), true);

        if ($id === null) {
            $response->getBody()->write(json_encode(['message' => 'ID del conductor no proporcionado']));
            return $response->withStatus(400)->withHeader("Content-Type", "application/json");
        }

        try {
            $conductor = $controller->updateConductor($id, $data);
            if ($conductor) {
                $response->getBody()->write(json_encode(['message' => 'Conductor actualizado exitosamente', 'conductor' => $conductor]));
                return $response->withHeader("Content-Type", "application/json");
            } else {
                $response->getBody()->write(json_encode(['message' => 'Conductor no encontrado']));
                return $response->withStatus(404)->withHeader("Content-Type", "application/json");
            }
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader("Content-Type", "application/json");
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['message' => 'Error: ' . $e->getMessage()]));
            return $response->withStatus(500)->withHeader("Content-Type", "application/json");
        }
    }

    function delete(Request $request, Response $response, $args): Response
    {
        $controller = new Conductores_Controller();
        $id = $args['id'] ?? null;

        if ($id === null) {
            $response->getBody()->write(json_encode(['message' => 'ID del conductor no proporcionado']));
            return $response->withStatus(400)->withHeader("Content-Type", "application/json");
        }

        try {
            $deleted = $controller->deleteConductor($id);
            if ($deleted) {
                $response->getBody()->write(json_encode(['message' => 'Conductor eliminado exitosamente']));
                return $response->withHeader("Content-Type", "application/json");
            } else {
                $response->getBody()->write(json_encode(['message' => 'Conductor no encontrado']));
                return $response->withStatus(404)->withHeader("Content-Type", "application/json");
            }
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['message' => 'Error: ' . $e->getMessage()]));
            return $response->withStatus(500)->withHeader("Content-Type", "application/json");
        }
    }

    public function changeStatus(Request $request, Response $response, $args): Response
    {
        $data = json_decode((string) $request->getBody(), true) ?? [];
        $controller = new Conductores_Controller();

        try {
            $conductor = $controller->changeStatus($args['id'], $data['estado'] ?? '');
            if (!$conductor) {
                $response->getBody()->write(json_encode(['message' => 'Conductor no encontrado']));
                return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
            }
            $response->getBody()->write(json_encode([
                'message' => 'Estado actualizado',
                'conductor' => $conductor,
            ]));
            return $response->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['message' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }
}