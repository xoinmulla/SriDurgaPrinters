<?php

class Router
{
    private $routes = [];

    public function get($path, $callback)
    {
        $this->routes['GET'][$path] = $callback;
    }

    public function post($path, $callback)
    {
        $this->routes['POST'][$path] = $callback;
    }

    public function dispatch()
    {
        $method = $_SERVER['REQUEST_METHOD'];

        $uri = parse_url(
            $_SERVER['REQUEST_URI'],
            PHP_URL_PATH
        );

        $basePath = rtrim(BASE_URL, '/');

        if (
            $basePath !== '' &&
            str_starts_with($uri, $basePath)
        ) {
            $uri = substr($uri, strlen($basePath));
        }

        $uri = '/' . trim($uri, '/');

        if ($uri === '//') {
            $uri = '/';
        }

        // AUTHENTICATION PROTECTION

        $isLoggedIn = !empty($_SESSION['auth_user']['id']);

        if (!$isLoggedIn && $uri !== '/login') {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if ($isLoggedIn && $uri === '/login') {
            header('Location: ' . BASE_URL . '/customers');
            exit;
        }

        // FIND ROUTE

        $callback = $this->routes[$method][$uri] ?? null;

        if (!$callback) {
            http_response_code(404);
            echo "404 - Page Not Found";
            return;
        }

        if (is_array($callback)) {

            [$controller, $action] = $callback;

            $instance = new $controller();

            call_user_func([$instance, $action]);

        } else {

            call_user_func($callback);
        }
    }
}