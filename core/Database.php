<?php

class Database
{
    private PDO $connection;

    public function __construct()
    {
        $dsn = "mysql:host=" . DB_HOST .
            ";dbname=" . DB_NAME .
            ";charset=utf8mb4";

        try {
            $this->connection = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

        } catch (PDOException $e) {
            error_log($e->getMessage());

            throw new RuntimeException(
                "Unable to connect to the database."
            );
        }
    }

    public function connect(): PDO
    {
        return $this->connection;
    }
}
