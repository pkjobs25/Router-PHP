<?php

// If you don't have an autoloader
require_once 'Router.php';

use Xesau\Router;

$router = new Router(function ($method, $path, $statusCode, $exception) {
    http_response_code($statusCode);
    include 'views/error.html';
});

$router->get('/', function () {
    // Home page
    include 'views/home.html';
});

// 1. Laravel-style fluent prefix()->group()
$router->prefix('/admin')->group(function (Router $router) {
    $router->get('/', function () {
        echo 'Admin Dashboard';
    });

    $router->get('/users', function () {
        echo 'Admin Users List';
    });

    $router->get('/users/(\d+)', function ($id) {
        echo "Admin User ID: {$id}";
    });
});

// Slug route example (alphabets / slug)
$router->get('/page/(.*)', function ($slug) {
    echo "Page Slug: {$slug}";
});

// 2. Laravel-style array group(['prefix' => ...]) + nested groups
$router->group(['prefix' => '/api'], function (Router $router) {
    $router->prefix('/v1')->group(function (Router $router) {
        $router->get('/status', function () {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'ok', 'version' => 'v1']);
        });

        $router->post('/items', function () {
            header('Content-Type: application/json');
            echo json_encode(['created' => true]);
        });
    });
});

// $router->get('/page/(.*)', ['PageController', 'viewPage']);
// $router->route(['OPTIONS', 'PUT'], '/test', 'PageController::test');

$router->dispatchGlobal();
