
<?php
$pageTitle = $pageTitle ?? 'Sri Durga Printers';
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle) ?> | Sri Durga Printers
    </title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
          rel="stylesheet">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet"
          href="<?= BASE_URL ?>/assets/css/style.css">

</head>

<body>

<div class="app-wrapper">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">

        <!-- Top Navigation -->

        <header class="topbar">

            <button class="mobile-menu-btn" id="menuToggle"
                    type="button" aria-label="Toggle menu">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="heading" style="font-family: 'Inter', sans-serif; font-size: 14px; font-weight: 600;">

                <i class="fa-solid fa-home"></i> /  BUSINESS MANAGEMENT SYSTEM (BMS)

            </div>

            <!-- <div class="topbar-actions">

                <button class="icon-btn" type="button"
                        aria-label="Notifications">
                    <i class="fa-regular fa-bell"></i>
                    <span class="notification-dot"></span>
                </button>

                <div class="admin-profile">

                    <div class="admin-avatar">A</div>

                    <div class="admin-info">
                        <strong>Admin</strong>
                        <small>Administrator</small>
                    </div>

                    <i class="fa-solid fa-chevron-down"></i>

                </div>

            </div> -->

        </header>

        <div class="page-content">
