<?php
$currentPage = $currentPage ?? 'customers';

$menuItems = [
    'customers' => [
        'label' => 'Customers',
        'icon' => 'fa-users',
        'url' => 'customers'
    ],
    'products' => [
        'label' => 'Products',
        'icon' => 'fa-box',
        'url' => 'products'
    ],
    'orders' => [
        'label' => 'Orders',
        'icon' => 'fa-file-invoice',
        'url' => 'orders'
    ],
    'payments' => [
        'label' => 'Payments',
        'icon' => 'fa-wallet',
        'url' => 'payments'
    ],
    'reports' => [
        'label' => 'Reports',
        'icon' => 'fa-chart-line',
        'url' => 'reports'
    ]
];
?>

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <div class="brand-logo sidebar-brand-image">
            <img src="<?= BASE_URL ?>/assets/images/durga-digital-prints-logo.png" alt="Sri Durga Digital Prints">
        </div>

        <div class="brand-text">
            <strong>Sri Durga</strong>
            <span>Printers</span>
        </div>
    </div>

    <div class="sidebar-menu">

        <div class="menu-label">MAIN MENU</div>

        <?php foreach ($menuItems as $key => $item): ?>

            <a href="<?= BASE_URL . '/' . $item['url'] ?>" class="nav-link <?= $currentPage === $key ? 'active' : '' ?>">

                <i class="fa-solid <?= $item['icon'] ?>"></i>

                <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>

            </a>

        <?php endforeach; ?>

    </div>

    <div class="sidebar-bottom">

        <form method="POST" action="<?= BASE_URL ?>/logout">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start">

                <i class="fa-solid fa-right-from-bracket"></i>

                <span>Logout</span>

            </button>

        </form>

        <div class="sidebar-version mt-3">

            Sri Durga Printers<br>

            <small>Management System</small>

        </div>

    </div>

</aside>

<style>
    .sidebar-brand-image {
        width: 58px;
        height: 58px;
        min-width: 58px;
        padding: 0;
        overflow: hidden;
        background: #fff;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sidebar-brand-image img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
</style>