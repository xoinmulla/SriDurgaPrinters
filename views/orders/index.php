<?php
require __DIR__ . '/../layouts/header.php';
?>

<style>
    .order-row {
        cursor: pointer;
        transition: background-color 0.2s ease;
    }

    .order-row:hover {
        background-color: #f5f1ff;
    }

    .order-row:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: -2px;
    }

    .order-bill-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        white-space: nowrap;
    }
</style>

<div class="page-heading">
    <div>
        <h1>Orders</h1>
        <p>Manage printing orders and customer transactions</p>
    </div>

    <a href="<?= BASE_URL ?>/orders/create" class="btn-primary-custom">
        <i class="fa-solid fa-plus me-2"></i>
        Create Order
    </a>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="custom-card">
    <h5 class="card-title mb-4">Order List</h5>

    <form method="GET" action="<?= BASE_URL ?>/orders" class="mb-4">
        <input
            type="text"
            name="q"
            class="form-control-custom"
            placeholder="Search order number, customer or mobile..."
            value="<?= htmlspecialchars($search ?? '') ?>"
        >
    </form>

    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Order Date</th>
                    <th>Product Amount</th>
                    <th>Bills</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $index => $order): ?>
                        <?php
                        $viewUrl = BASE_URL . '/orders/view?id=' . (int) $order['id'];
                        $billUrl = BASE_URL . '/orders/bill?id=' . (int) $order['id'];
                        $hasGst = (int) ($order['gst_status'] ?? 0) === 1;
                        ?>
                        <tr
                            class="order-row"
                            data-view-url="<?= htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="0"
                            role="link"
                            aria-label="View order <?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong><?= htmlspecialchars($order['order_number']) ?></strong>
                            </td>

                            <td><?= htmlspecialchars($order['customer_name']) ?></td>

                            <td><?= htmlspecialchars($order['mobile_number']) ?></td>

                            <td><?= date('d M Y', strtotime($order['order_date'])) ?></td>

                            <td>
                                ₹<?= number_format(
                                    (
                                        isset($order['payable_amount']) &&
                                        (float) $order['payable_amount'] > 0
                                    )
                                        ? (float) $order['payable_amount']
                                        : (float) $order['total_amount'],
                                    2
                                ) ?>
                            </td>

                            <td>
                                <a
                                    href="<?= htmlspecialchars($billUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    class="btn-outline-custom btn-sm order-bill-link"
                                    onclick="event.stopPropagation();"
                                    title="<?= $hasGst ? 'Generate GST Tax Invoice' : 'Generate Cash Bill' ?>"
                                >
                                    <i class="fa-solid fa-file-invoice"></i>
                                    <?= $hasGst ? 'GST Bill' : 'Cash Bill' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            No orders found. Create your first order.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-4 text-secondary small">
        Showing <?= count($orders) ?> orders
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.order-row').forEach(function (row) {
            row.addEventListener('click', function (event) {
                if (event.target.closest('a, button')) {
                    return;
                }
                window.location.href = row.dataset.viewUrl;
            });

            row.addEventListener('keydown', function (event) {
                if ((event.key === 'Enter' || event.key === ' ') &&
                    !event.target.closest('a, button')) {
                    event.preventDefault();
                    window.location.href = row.dataset.viewUrl;
                }
            });
        });
    });
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
