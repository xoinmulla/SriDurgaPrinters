<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Database.php';

$database = new Database();
$conn = $database->connect();

$userCount = (int) $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

$message = '';

if ($userCount > 0) {
    die('An administrator account already exists. Setup is closed.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $username === '' ||
        $fullName === '' ||
        strlen($password) < 8
    ) {
        $message = 'Enter all details. Password must contain at least 8 characters.';
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO users (
                username,
                password_hash,
                full_name,
                role,
                is_active
            ) VALUES (
                :username,
                :password_hash,
                :full_name,
                'admin',
                1
            )"
        );

        try {

            $stmt->execute([
                'username' => $username,
                'password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                'full_name' => $fullName
            ]);

            $message = 'Administrator account created successfully. Delete this setup file now.';

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $message = 'Unable to create account. Check the username and try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Administrator</title>
</head>

<body>

    <h2>Create Administrator Account</h2>

    <?php if ($message !== ''): ?>
        <p>
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($userCount === 0): ?>

        <form method="POST">

            <p>
                <label>Full Name</label><br>
                <input type="text" name="full_name" required>
            </p>

            <p>
                <label>Username</label><br>
                <input type="text" name="username" required>
            </p>

            <p>
                <label>Password (minimum 8 characters)</label><br>
                <input type="password" name="password" minlength="8" required>
            </p>

            <button type="submit">Create Administrator</button>

        </form>

    <?php endif; ?>

</body>

</html>