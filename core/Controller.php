
<?php

class Controller
{
    protected function view($view, $data = [])
    {
        $file = dirname(__DIR__) . '/views/' . $view . '.php';

        if (!file_exists($file)) {
            http_response_code(404);
            die("View not found.");
        }

        extract($data);

        require $file;
    }

    protected function redirect($url)
    {
        header("Location: " . BASE_URL . $url);
        exit;
    }

    protected function json($data, $status = 200)
    {
        http_response_code($status);

        header('Content-Type: application/json');

        echo json_encode($data);
        exit;
    }
}
