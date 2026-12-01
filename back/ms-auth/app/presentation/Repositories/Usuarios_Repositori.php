<?php

namespace App\Presentation\Repositories;

use App\Controllers\Usuarios_controller;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Usuarios_Repositori
{
    public function all(Request $request, Response $response, $args): Response
    {
        $controller = new Usuarios_controller();
        $rows = $controller->get_users();
        $response->getBody()->write($rows->toJson());
        return $response->withHeader("Content-Type", "application/json");
    }

    public function login(Request $request, Response $response, $args): Response
    {
        $controller = new Usuarios_controller();
        $data = $request->getParsedBody();
        if (!is_array($data)) {
            $data = json_decode((string) $request->getBody(), true) ?? [];
        }
        $email = $data['username'] ?? $data['email'] ?? '';
        $password = $data['password'] ?? '';

        try {
            $user = $controller->login($email, $password);
            if ($user) {
                $response->getBody()->write(json_encode([
                    'message' => 'Login successful',
                    'token' => $user->token,
                    'user' => $user,
                ]));
                return $response->withHeader("Content-Type", "application/json");
            } else {
                $response->getBody()->write(json_encode(['message' => 'Invalid credentials']));
                return $response->withStatus(401)->withHeader("Content-Type", "application/json");
            }
        } catch (ModelNotFoundException $e) {
            $response->getBody()->write(json_encode(['message' => 'User not found']));
            return $response->withStatus(404)->withHeader("Content-Type", "application/json");
        }
    }

    public function logout(Request $request, Response $response, $args): Response
    {
        $authorization = $request->getHeaderLine('Authorization');
        $token = str_starts_with($authorization, 'Bearer ')
            ? trim(substr($authorization, 7))
            : '';

        $loggedOut = (new Usuarios_controller())->logout($token);
        $response->getBody()->write(json_encode([
            'message' => $loggedOut ? 'Logout successful' : 'Invalid or inactive session',
        ]));

        return $response
            ->withStatus($loggedOut ? 200 : 401)
            ->withHeader('Content-Type', 'application/json');
    }

    public function validateSession(Request $request, Response $response, $args): Response
    {
        $authorization = $request->getHeaderLine('Authorization');
        $token = str_starts_with($authorization, 'Bearer ')
            ? trim(substr($authorization, 7))
            : '';

        $user = (new Usuarios_controller())->validateToken($token);
        $response->getBody()->write(json_encode([
            'valid' => $user !== null,
            'user' => $user,
        ]));

        return $response
            ->withStatus($user ? 200 : 401)
            ->withHeader('Content-Type', 'application/json');
    }

    public function register(Request $request, Response $response, $args): Response
    {
        $controller = new Usuarios_controller();
        $data = json_decode($request->getBody(), true);
        $nombre = $data['nombre'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        try {
            $user = $controller->register($nombre, $email, $password);
            if ($user) {
                $response->getBody()->write(json_encode(['message' => 'User registered successfully', 'user' => $user]));
                return $response->withHeader("Content-Type", "application/json");
            } else {
                $response->getBody()->write(json_encode(['message' => 'Registration failed']));
                return $response->withStatus(400)->withHeader("Content-Type", "application/json");
            }
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['message' => 'Error: ' . $e->getMessage()]));
            return $response->withStatus(500)->withHeader("Content-Type", "application/json");
        }
    }
}