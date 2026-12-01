<?php
//MODIFICAR SI ES NECESARIO!!!!!!!!!!!

// use Psr\Http\Message\ResponseInterface as Response;
// use Psr\Http\Message\ServerRequestInterface as Request;
use App\Presentation\Repositories\Usuarios_Repositori;
use Slim\App;

return function (App $app) {
    // $app->get('/usuarios', function (Request $request, Response $response, $args) {
    //     $repository = new UserRepository();
    //     return $repository->all($request, $response, $args);
    // });
    
    $app->post('/login', [Usuarios_Repositori::class, 'login']);
    $app->post('/logout', [Usuarios_Repositori::class, 'logout']);
    $app->get('/session/validate', [Usuarios_Repositori::class, 'validateSession']);
};