<?php
$pageTitle = $pageTitle ?? 'Sri Durga Printers';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle) ?> | Sri Durga Printers
    </title>

    <!-- Website Favicon -->
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/durga-digital-prints-logo.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/images/durga-digital-prints-logo.png">

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">

    <style>
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .topbar-admin {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-left: auto;
            white-space: nowrap;
        }

        .topbar-admin-avatar {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #6c47d6;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .topbar-admin-info {
            display: flex;
            flex-direction: column;
            line-height: 1.25;
        }

        .topbar-admin-info strong {
            color: #172033;
            font-size: 13px;
            font-weight: 700;
        }

        .topbar-admin-info small {
            color: #7b8498;
            font-size: 11px;
        }

        @media (max-width: 576px) {
            .topbar-admin-info small {
                display: none;
            }

            .topbar-admin-info strong {
                max-width: 105px;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }
    </style>

</head>

<body>

    <div class="app-wrapper">

        <?php require __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- Top Navigation -->

            <header class="topbar">

                <button class="mobile-menu-btn" id="menuToggle" type="button" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div class="heading" style="font-family: 'Inter', sans-serif; font-size: 14px; font-weight: 600;">

                    <i class="fa-solid fa-home"></i> / BUSINESS MANAGEMENT SYSTEM (BMS)

                </div>

                <?php
                $adminName = trim((string) ($_SESSION['auth_user']['full_name'] ?? 'Admin'));
                $adminRole = ucfirst((string) ($_SESSION['auth_user']['role'] ?? 'Administrator'));
                $adminInitial = function_exists('mb_substr')
                    ? mb_strtoupper(mb_substr($adminName, 0, 1, 'UTF-8'), 'UTF-8')
                    : strtoupper(substr($adminName, 0, 1));
                ?>

                <div class="topbar-admin" title="<?= htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="topbar-admin-avatar">
                        <?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <div class="topbar-admin-info">
                        <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8') ?></small>
                    </div>
                </div>

            </header>

            <div class="page-content">