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
                ₹<?= number_format($summary['total_received'], 2) ?>
            </h3>
        </div>
    </div>

    <div class="col-md-4">
        <div class="custom-card">
            <small class="text-secondary">Outstanding Balance</small>

            <h3 class="mt-2 mb-0 text-danger">
                ₹<?= number_format($summary['total_outstanding'], 2) ?>
            </h3>
        </div>
    </div>

    <div class="col-md-4">
        <div class="custom-card">
            <small class="text-secondary">Payment Transactions</small>

            <h3 class="mt-2 mb-0">
                <?= number_format($summary['total_transactions']) ?>
            </h3>
        </div>
    </div>

</div>


<!-- PAYMENT LIST -->

<div class="custom-card">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h5 class="card-title mb-0">
            Payment Transactions
        </h5>

    </div>

    <!-- AUTO SEARCH FORM -->

    <form method="GET" action="<?= BASE_URL ?>/payments" class="row g-3 mb-4" id="paymentSearchForm" autocomplete="off">

        <div class="col-md-9">

            <input type="text" name="q" id="paymentSearchInput" class="form-control-custom"
                placeholder="Search payment number, order, customer or mobile..."
                value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">

        </div>

        <div class="col-md-3">

            <select name="status" id="paymentStatusFilter" class="form-control-custom">

                <option value="">All Status</option>

                <?php foreach (['Paid', 'Partially Paid'] as $s): ?>

                    <option value="<?= htmlspecialchars($s) ?>" <?= ($status ?? '') === $s ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

    </form>


    <div class="table-responsive">

        <table class="custom-table">

            <thead>
                <tr>
                    <th>No</th>
                    <th>Company Name</th>
                    <th>Customer Name</th>
                    <th>Payment Date</th>
                    <th>Mobile No</th>
                    <th>Product Name</th>
                    <th>Job Name</th>
                    <th>Amount Paid</th>
                    <th>Pending Balance</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($payments)): ?>

                    <?php $serialNumber = 1; ?>
                    <?php foreach ($payments as $p): ?>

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

                            <td><?= $serialNumber++ ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        $p['company_name'] ?: '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>
                            </td>
                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        $p['customer_name'] ?: '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <?= date('d M Y', strtotime($p['payment_date'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $p['mobile_number'] ?: '—',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        $p['product_names'] ?: '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $p['job_names'] ?: '—',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <strong>
                                    ₹<?= number_format((float) $p['amount_paid'], 2) ?>
                                </strong>
                            </td>

                            <td>
                                <span class="<?= $pending > 0 ? 'text-danger' : 'text-success' ?>">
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
                        <td colspan="9" class="text-center py-5">

                            <i class="fa-solid fa-wallet fa-2x text-secondary mb-3"></i>

                            <h6>No Payments Found</h6>

                            <p class="text-secondary">
                                No matching payment transactions found.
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

        // ----------------------------------
        // AUTOMATIC PAYMENT SEARCH
        // ----------------------------------

        const searchForm = document.getElementById('paymentSearchForm');
        const searchInput = document.getElementById('paymentSearchInput');
        const statusFilter = document.getElementById('paymentStatusFilter');

        let searchTimer = null;

        if (searchForm && searchInput && statusFilter) {

            // Search automatically after typing stops
            searchInput.addEventListener('input', function () {

                clearTimeout(searchTimer);

                searchTimer = setTimeout(function () {
                    searchForm.submit();
                }, 350);

            });

            // Apply status filter immediately
            statusFilter.addEventListener('change', function () {

                clearTimeout(searchTimer);
                searchForm.submit();

            });

        }


        // ----------------------------------
        // CLICKABLE PAYMENT ROWS
        // ----------------------------------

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