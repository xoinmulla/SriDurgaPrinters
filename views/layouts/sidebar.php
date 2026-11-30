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
        <div class="brand-logo">
            <i class="fa-solid fa-print"></i>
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

                <span><?= $item['label'] ?></span>

            </a>

        <?php endforeach; ?>

    </div>

    <div class="sidebar-bottom">

        <div class="sidebar-user mb-3">

            <div class="d-flex align-items-center gap-2">

                <div class="brand-logo" style="width:36px;height:36px;font-size:14px;">

                    <i class="fa-solid fa-user"></i>

                </div>

                <div>

                    <strong class="d-block">
                        <?= htmlspecialchars(
                            $_SESSION['auth_user']['full_name'] ?? 'Admin'
                        ) ?>
                    </strong>

                    <small class="text-secondary">
                        <?= htmlspecialchars(
                            ucfirst($_SESSION['auth_user']['role'] ?? 'Administrator')
                        ) ?>
                    </small>

                </div>

            </div>

        </div>

        <form method="POST" action="<?= BASE_URL ?>/logout">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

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