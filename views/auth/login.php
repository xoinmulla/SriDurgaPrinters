<?php
$username = $username ?? '';
$error = $error ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Sri Durga Printers</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #f6f5fb;
            font-family: 'Inter', sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            padding: 42px;
            border: 1px solid #eeeaf7;
            border-radius: 18px;
            box-shadow: 0 15px 45px rgba(40, 30, 80, 0.08);
        }

        .brand-logo {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
            color: #ffffff;
            background: #7047df;
            border-radius: 15px;
            font-size: 25px;
        }

        .brand-name {
            font-size: 21px;
            font-weight: 800;
            color: #202039;
        }

        .brand-subtitle {
            color: #85839a;
            font-size: 13px;
        }

        .login-heading {
            margin-top: 32px;
            font-size: 25px;
            font-weight: 700;
            color: #202039;
        }

        .login-description {
            color: #85839a;
            font-size: 14px;
            margin-bottom: 28px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #45435c;
        }

        .form-control {
            min-height: 48px;
            border: 1px solid #e7e3ef;
            border-radius: 9px;
            font-size: 14px;
            box-shadow: none !important;
        }

        .form-control:focus {
            border-color: #7047df;
        }

        .login-button {
            width: 100%;
            min-height: 49px;
            border: none;
            border-radius: 9px;
            color: #ffffff;
            background: #7047df;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .login-button:hover {
            background: #5e37c7;
        }

        .login-footer {
            margin-top: 28px;
            text-align: center;
            color: #9290a3;
            font-size: 12px;
        }
    </style>

</head>

<body>

    <div class="login-card">

        <div class="brand-logo">
            <i class="fa-solid fa-print"></i>
        </div>

        <div class="brand-name">
            Sri Durga Printers
        </div>

        <div class="brand-subtitle">
            BUSINESS MANAGEMENT SYSTEM
        </div>

        <h1 class="login-heading">
            Welcome Back
        </h1>

        <p class="login-description">
            Sign in to access your management dashboard.
        </p>

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger py-2 small">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/login">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">

                <label class="form-label">
                    Username
                </label>

                <input type="text" name="username" class="form-control" placeholder="Enter your username"
                    value="<?= htmlspecialchars($username) ?>" autocomplete="username" required>

            </div>

            <div class="mb-4">

                <label class="form-label">
                    Password
                </label>

                <input type="password" name="password" class="form-control" placeholder="Enter your password"
                    autocomplete="current-password" required>

            </div>

            <button type="submit" class="login-button">

                <i class="fa-solid fa-right-to-bracket me-2"></i>
                Sign In

            </button>

        </form>

        <div class="login-footer">
            © <?= date('Y') ?> Sri Durga Printers. All rights reserved.
        </div>

    </div>

</body>

</html>