
<?php

spl_autoload_register(function ($class) {

    $directories = [
        __DIR__ . '/',
        dirname(__DIR__) . '/controllers/',
        dirname(__DIR__) . '/modules/',
        dirname(__DIR__) . '/operations/'
    ];

    foreach ($directories as $directory) {

        $file = $directory . $class . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
