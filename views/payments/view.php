
<?php
require __DIR__ . '/../layouts/header.php';

$totalPaid = (float)$order['total_paid'];
$payable = (float)$payment['payable_amount'];

$pending = max(0, $payable - $totalPaid);

$status = $pending <= 0.009
    ? 'Paid'
    : ($totalPaid > 0 ? 'Partially Paid' : 'Pending');
?>

<div class="page-heading">

    <div>
        <h1>Payment Details</h1>

        <p>
            <?= htmlspecialchars($payment['payment_number']) ?>
        </p>
    </div>

    <div class="d-flex gap-2">

        <!-- <a href="<?= BASE_URL ?>/payments/edit?id=<?= (int)$payment['id'] ?>"
           class="btn-primary-custom">

            <i class="fa-solid fa-pen me-2"></i>
            Edit Payment

        </a> -->

        <a href="<?= BASE_URL ?>/payments"
           class="btn-outline-custom">

            <i class="fa-solid fa-arrow-left me-2"></i>
            Back

        </a>

    </div>

</div>


<!-- PAYMENT STATUS -->

<div class="custom-card mb-4">

    <div class="d-flex justify-content-between align-items-center">

        <div>

            <small class="text-secondary">Payment Status</small>

            <h4 class="mt-2 mb-0">

                <?= htmlspecialchars($status) ?>

            </h4>

        </div>

        <span class="status-badge <?= $status === 'Paid'
            ? 'balance-paid'
            : ($status === 'Pending'
                ? 'balance-pending'
                : 'balance-partial') ?>">

            <?= htmlspecialchars($status) ?>

        </span>

    </div>

</div>


<!-- CUSTOMER INFORMATION -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        Customer Information
    </h5>

    <div class="row g-3">

        <div class="col-md-4">

            <small class="text-secondary">Customer Name</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['customer_name']) ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary">Company</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['company_name'] ?? '-') ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary">Mobile Number</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['mobile_number']) ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary">City</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['city'] ?? '-') ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary">Order Number</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['order_number']) ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary">Payment Number</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['payment_number']) ?>
            </strong>

        </div>

    </div>

</div>


<!-- TRANSACTION DETAILS -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        Transaction Details
    </h5>

    <div class="row g-4">

        <div class="col-md-4">

            <small class="text-secondary">Payment Date</small>

            <strong class="d-block">
                <?= date(
                    'd M Y',
                    strtotime($payment['payment_date'])
                ) ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary">Payment Mode</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['payment_mode']) ?>
            </strong>

        </div>

        <!-- <div class="col-md-4">

            <small class="text-secondary">GST Status</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['gst_status']) ?>
            </strong>

        </div> -->

        <div class="col-md-4">

            <small class="text-secondary">Amount Received</small>

            <strong class="d-block text-success">
                ₹<?= number_format(
                    (float)$payment['amount_paid'], 2
                ) ?>
            </strong>

        </div>

        <!-- <div class="col-md-4">

            <small class="text-secondary">GST Amount</small>

            <strong class="d-block">
                ₹<?= number_format(
                    (float)$payment['gst_amount'], 2
                ) ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary">Payment Remarks</small>

            <strong class="d-block">
                <?= htmlspecialchars($payment['remarks'] ?: '-') ?>
            </strong>

        </div> -->

    </div>

</div>


<!-- ORDER PAYMENT SUMMARY -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        Order Payment Summary
    </h5>

    <div class="order-summary-row">

        <span>Order Amount</span>

        <strong>
            ₹<?= number_format(
                (float)$payment['order_amount'], 2
            ) ?>
        </strong>

    </div>

    

    <div class="order-summary-row">

        <span>Total Payable</span>

        <strong>
            ₹<?= number_format($payable, 2) ?>
        </strong>

    </div>

    <div class="order-summary-row">

        <span>Total Received</span>

        <strong class="text-success">
            ₹<?= number_format($totalPaid, 2) ?>
        </strong>

    </div>

    <hr>

    <div class="order-summary-row total-row">

        <strong>Outstanding Balance</strong>

        <strong>
            ₹<?= number_format($pending, 2) ?>
        </strong>

    </div>

</div>


<!-- PAYMENT HISTORY -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        Payment History
    </h5>

    <div class="table-responsive">

        <table class="custom-table">

            <thead>

                <tr>
                    <th>Payment ID</th>
                    <th>Date</th>
                    <th>Payment Mode</th>
                    <th>Amount Received</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($history as $item): ?>

                    <tr>

                        <td>
                            <strong>
                                <?= htmlspecialchars(
                                    $item['payment_number']
                                ) ?>
                            </strong>
                        </td>

                        <td>
                            <?= date(
                                'd M Y',
                                strtotime($item['payment_date'])
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($item['payment_mode']) ?>
                        </td>

                        <td>
                            <strong class="text-success">
                                ₹<?= number_format(
                                    (float)$item['amount_paid'], 2
                                ) ?>
                            </strong>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- EDIT HISTORY -->

<?php if (!empty($audit)): ?>

<div class="custom-card">

    <h5 class="card-title mb-4">
        Payment Modification History
    </h5>

    <div class="table-responsive">

        <table class="custom-table">

            <thead>

                <tr>
                    <th>Changed On</th>
                    <th>Previous Amount</th>
                    <th>Updated Amount</th>
                    <th>Previous Mode</th>
                    <th>Updated Mode</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($audit as $record): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($record['changed_at']) ?>
                        </td>

                        <td>
                            ₹<?= number_format(
                                (float)$record['old_amount'], 2
                            ) ?>
                        </td>

                        <td>
                            ₹<?= number_format(
                                (float)$record['new_amount'], 2
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $record['old_payment_mode']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $record['new_payment_mode']
                            ) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

<?php endif; ?>


<?php require __DIR__ . '/../layouts/footer.php'; ?>
