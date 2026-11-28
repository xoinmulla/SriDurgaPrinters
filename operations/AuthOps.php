<?php

class AuthOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function getByUsername(string $username): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT
                id,
                username,
                password_hash,
                full_name,
                role,
                is_active
             FROM users
             WHERE username = :username
             LIMIT 1"
        );

        $stmt->execute([
            'username' => $username
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    public function verifyCredentials(
        string $username,
        string $password
    ): ?array {

        $user = $this->getByUsername($username);

        if (!$user || (int) $user['is_active'] !== 1) {
            return null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }

        return [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role']
        ];
    }
}