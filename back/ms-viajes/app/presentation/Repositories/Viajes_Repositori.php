<?php

namespace App\Presentation\Repositories;

use App\Controllers\Viajes_Controller;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Viajes_Repositori
{
    public function all(Request $request, Response $response, array $args): Response
    {
        $params = $request->getQueryParams();
        $rows = (new Viajes_Controller())->all($params['estado'] ?? null);
        $response->getBody()->write(json_encode($rows));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function history(Request $request, Response $response, array $args): Response
    {
        $rows = (new Viajes_Controller())->history($args['id']);
        $response->getBody()->write(json_encode($rows));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function start(Request $request, Response $response, array $args): Response
    {
        return $this->executeState($response, fn () => (new Viajes_Controller())->start($args['id']));
    }

    public function updateState(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody() ?? [];
        return $this->executeState(
            $response,
            fn () => (new Viajes_Controller())->updateState($args['id'], $data['estado'] ?? '', $data['novedad'] ?? null)
        );
    }

    public function novelty(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody() ?? [];
        return $this->executeState(
            $response,
            fn () => (new Viajes_Controller())->registerNovelty($args['id'], $data['novedad'] ?? '')
        );
    }

    public function finish(Request $request, Response $response, array $args): Response
    {
        return $this->executeState($response, fn () => (new Viajes_Controller())->finish($args['id']));
    }

    private function executeState(Response $response, callable $operation): Response
    {
        try {
            $row = $operation();
            $response->getBody()->write(json_encode($row));
            return $response->withStatus(200)->withHeader('Content-Type', 'application/json');
        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withStatus(422)->withHeader('Content-Type', 'application/json');
        }
    }
}