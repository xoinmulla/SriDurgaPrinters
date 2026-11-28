<?php
require __DIR__ . '/../layouts/header.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<div class="page-heading">

    <div>
        <h1>Payments</h1>
        <p>Record payments and manage outstanding balances</p>
    </div>

    <a href="<?= BASE_URL ?>/payments/create" class="btn-primary-custom">

        <i class="fa-solid fa-plus me-2"></i>
        Record Payment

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


<!-- SUMMARY CARDS -->

<div class="row g-3 mb-4">

    <div class="col-md-4">
        <div class="custom-card">
            <small class="text-secondary">Total Payments Received</small>

            <h3 class="mt-2 mb-0">
                ₹<?= number_format(
                    $summary['total_received'],
                    2
                ) ?>
            </h3>
        </div>
    </div>

    <div class="col-md-4">
        <div class="custom-card">
            <small class="text-secondary">Outstanding Balance</small>

            <h3 class="mt-2 mb-0 text-danger">
                ₹<?= number_format(
                    $summary['total_outstanding'],
                    2
                ) ?>
            </h3>
        </div>
    </div>

    <div class="col-md-4">
        <div class="custom-card">
            <small class="text-secondary">Payment Transactions</small>

            <h3 class="mt-2 mb-0">
                <?= number_format(
                    $summary['total_transactions']
                ) ?>
            </h3>
        </div>
    </div>

</div>


<!-- PAYMENT LIST -->

<div class="custom-card">

    <div class="d-flex justify-content-between
                align-items-center mb-4">

        <h5 class="card-title mb-0">
            Payment Transactions
        </h5>

    </div>

    <form method="GET" action="<?= BASE_URL ?>/payments" class="row g-3 mb-4">

        <div class="col-md-8">

            <input type="text" name="q" class="form-control-custom"
                placeholder="Search payment number, order, customer or mobile..."
                value="<?= htmlspecialchars($search) ?>">

        </div>

        <div class="col-md-3">

            <select name="status" class="form-control-custom">

                <option value="">All Status</option>

                <?php foreach (
                    ['Paid', 'Partially Paid'] as $s
                ): ?>

                    <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>

                        <?= $s ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-md-1">

            <button class="btn-primary-custom w-100">
                <i class="fa-solid fa-search"></i>
            </button>

        </div>

    </form>


    <div class="table-responsive">

        <table class="custom-table">

            <thead>

                <tr>
                    <th>#</th>
                    <th>Payment ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Payment Date</th>
                    <th>Amount Paid</th>
                    <th>Pending Balance</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

                <?php if (!empty($payments)): ?>

                    <?php foreach ($payments as $index => $p): ?>

                        <?php
                        $pending = max(
                            0,
                            (float) $p['payable_amount'] -
                            (float) $p['total_paid']
                        );

                        if ($pending <= 0.009) {
                            $paymentStatus = 'Paid';
                        } elseif ((float) $p['total_paid'] > 0) {
                            $paymentStatus = 'Partially Paid';
                        } else {
                            $paymentStatus = 'Pending';
                        }

                        $viewUrl = BASE_URL .
                            '/payments/view?id=' .
                            (int) $p['id'];
                        ?>

                        <tr class="payment-clickable-row" data-href="<?= htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="0" role="link"
                            aria-label="View payment <?= htmlspecialchars($p['payment_number'], ENT_QUOTES, 'UTF-8') ?>">

                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        $p['payment_number']
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $p['order_number']
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        $p['customer_name']
                                    ) ?>
                                </strong>

                                <small class="d-block text-secondary">
                                    <?= htmlspecialchars(
                                        $p['mobile_number']
                                    ) ?>
                                </small>
                            </td>

                            <td>
                                <?= date(
                                    'd M Y',
                                    strtotime($p['payment_date'])
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    ₹<?= number_format(
                                        (float) $p['amount_paid'],
                                        2
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <span class="<?= $pending > 0
                                    ? 'text-danger'
                                    : 'text-success' ?>">

                                    ₹<?= number_format($pending, 2) ?>

                                </span>
                            </td>

                            <td>

                                <span class="status-badge <?= $paymentStatus === 'Paid'
                                    ? 'balance-paid'
                                    : ($paymentStatus === 'Pending'
                                        ? 'balance-pending'
                                        : 'balance-partial') ?>">

                                    <?= $paymentStatus ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" class="text-center py-5">

                            <i class="fa-solid fa-wallet fa-2x
                                      text-secondary mb-3"></i>

                            <h6>No Payments Found</h6>

                            <p class="text-secondary">
                                Record your first customer payment.
                            </p>

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="mt-4 text-secondary small">
        Showing <?= count($payments) ?> payment transactions
    </div>

</div>

<style>
    .payment-clickable-row {
        cursor: pointer;
    }

    .payment-clickable-row:hover {
        background-color: rgba(108, 71, 214, 0.06);
    }

    .payment-clickable-row:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: -2px;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        document.querySelectorAll('.payment-clickable-row').forEach(function (row) {

            row.addEventListener('click', function () {
                const url = this.dataset.href;

                if (url) {
                    window.location.href = url;
                }
            });

            row.addEventListener('keydown', function (event) {

                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();

                    const url = this.dataset.href;

                    if (url) {
                        window.location.href = url;
                    }
                }

            });

        });

    });
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>