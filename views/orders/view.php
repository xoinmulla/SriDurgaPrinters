<?php
require __DIR__ . '/../layouts/header.php';

$order = $order ?? [];

$items = $order['items'] ?? [];
$additionalWork = $order['additional_work'] ?? [];
$baseAmount = (float) ($order['total_amount'] ?? 0);
$gstAmount = (float) ($order['gst_amount'] ?? 0);
$gstType = $order['gst_type'] ?? 'none';
$sgstAmount = $gstType === 'intra' ? round($gstAmount / 2, 2) : 0.00;
$cgstAmount = $gstType === 'intra' ? round($gstAmount - $sgstAmount, 2) : 0.00;
$igstAmount = $gstType === 'inter' ? $gstAmount : 0.00;

$finalAmount = (
    isset($order['payable_amount']) &&
    (float) $order['payable_amount'] > 0
)
    ? (float) $order['payable_amount']
    : $baseAmount;

$money = function ($amount) {
    return '₹' . number_format((float) $amount, 2);
};

$customerName = $order['customer_name'] ?? '';
$companyName = $order['company_name'] ?? '';
?>

<!-- PAGE HEADING -->

<div class="page-heading">

    <div>
        <h1>Order Details</h1>
        <p>
            View complete printing order information and charges
        </p>
    </div>

    <div class="d-flex gap-2">

        <a href="<?= BASE_URL ?>/orders" class="btn-outline-custom">

            <i class="fa-solid fa-arrow-left me-2"></i>
            Back to Orders

        </a>

        <!-- <button type="button"
                class="btn-primary-custom"
                onclick="window.print()">

            <i class="fa-solid fa-print me-2"></i>
            Print Order

        </button> -->

    </div>

</div>


<!-- ORDER INFORMATION -->

<div class="custom-card mb-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h5 class="card-title mb-0">
            <i class="fa-solid fa-receipt me-2"></i>
            Order Information
        </h5>

        <span class="status-badge balance-pending">
            <?= htmlspecialchars(
                $order['calculation_status'] ?? 'Not specified'
            ) ?>
        </span>

    </div>

    <div class="row g-4">

        <div class="col-md-3">
            <small class="text-secondary d-block">Order Number</small>
            <strong>
                <?= htmlspecialchars($order['order_number'] ?? '-') ?>
            </strong>
        </div>

        <div class="col-md-3">
            <small class="text-secondary d-block">Order Date</small>
            <strong>
                <?= !empty($order['order_date'])
                    ? date('d M Y', strtotime($order['order_date']))
                    : '-' ?>
            </strong>
        </div>

        <div class="col-md-3">
            <small class="text-secondary d-block">Order ID</small>
            <strong>
                #<?= (int) ($order['id'] ?? 0) ?>
            </strong>
        </div>

        <div class="col-md-3">
            <small class="text-secondary d-block">Created At</small>
            <strong>
                <?= !empty($order['created_at'])
                    ? date('d M Y, h:i A', strtotime($order['created_at']))
                    : '-' ?>
            </strong>
        </div>

    </div>

</div>


<!-- CUSTOMER INFORMATION -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        <i class="fa-solid fa-user me-2"></i>
        Customer Information
    </h5>

    <div class="row g-4">

        <div class="col-md-4">

            <small class="text-secondary d-block">
                Customer Name
            </small>

            <strong>
                <?= htmlspecialchars($customerName ?: '-') ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary d-block">
                Company Name
            </small>

            <strong>
                <?= htmlspecialchars($companyName ?: '-') ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary d-block">
                Mobile Number
            </small>

            <strong>
                <?= htmlspecialchars(
                    $order['mobile_number'] ?? '-'
                ) ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary d-block">
                City
            </small>

            <strong>
                <?= htmlspecialchars($order['city'] ?? '-') ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary d-block">
                Address
            </small>

            <strong>
                <?= htmlspecialchars($order['address'] ?? '-') ?>
            </strong>

        </div>

        <div class="col-md-4">

            <small class="text-secondary d-block">
                GST Number
            </small>

            <strong>
                <?= htmlspecialchars($order['gst_number'] ?? '-') ?>
            </strong>

        </div>

    </div>

</div>



<!-- ORDER ITEMS -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        <i class="fa-solid fa-box-open me-2"></i>
        Order Items
    </h5>

    <div class="table-responsive">

        <table class="custom-table">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Product Name</th>
                    <th>Job Name</th>
                    <th>Printing Side</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($items)): ?>

                    <?php foreach ($items as $index => $item): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        $item['product_name'] ?? '-'
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    trim($item['job_name'] ?? '') ?: '-'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $item['printing_side'] ?? '-'
                                ) ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (int) ($item['quantity'] ?? 0)
                                ) ?>
                            </td>

                            <td>
                                <?= $money($item['unit_price'] ?? 0) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= $money(
                                        $item['product_amount'] ?? 0
                                    ) ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-4">
                            No order items found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>



<!-- ADDITIONAL WORK -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        <i class="fa-solid fa-gears me-2"></i>
        Additional Work
    </h5>

    <div class="table-responsive">

        <table class="custom-table">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Service</th>
                    <th>Option</th>
                    <th>Side</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($additionalWork)): ?>

                    <?php foreach (
                        $additionalWork as $index => $work
                    ): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars(
                                        ucwords(str_replace(
                                            '_',
                                            ' ',
                                            $work['service_type'] ?? '-'
                                        ))
                                    ) ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $work['option_name'] ?? '-'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $work['service_side'] ?? '-'
                                ) ?>
                            </td>

                            <td>
                                <?= $work['quantity'] !== null
                                    ? number_format(
                                        (int) $work['quantity']
                                    )
                                    : '-' ?>
                            </td>

                            <td>
                                <?= $money($work['unit_price'] ?? 0) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= $money($work['amount'] ?? 0) ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-4">
                            No additional work selected.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- ORDER SUMMARY -->

<div class="custom-card mb-4">

    <h5 class="card-title mb-4">
        <i class="fa-solid fa-calculator me-2"></i>
        Order Summary
    </h5>

    <div class="order-summary-row">
        <span>Product Amount</span>
        <strong>
            <?= $money($order['product_amount'] ?? 0) ?>
        </strong>
    </div>

    <div class="order-summary-row">
        <span>Half Cutting</span>
        <strong>
            <?= $money($order['half_cutting_amount'] ?? 0) ?>
        </strong>
    </div>

    <div class="order-summary-row">
        <span>Lamination</span>
        <strong>
            <?= $money($order['lamination_amount'] ?? 0) ?>
        </strong>
    </div>

    <div class="order-summary-row">
        <span>Creasing</span>
        <strong>
            <?= $money($order['creasing_amount'] ?? 0) ?>
        </strong>
    </div>

    <hr>

    <!-- GST BREAKDOWN: SHOW THE TAX TYPE SAVED WITH THIS ORDER -->

    <?php if ($gstAmount > 0 && $gstType === 'intra'): ?>
        <div class="order-summary-row">
            <span>SGST (9%)</span>
            <strong><?= $money($sgstAmount) ?></strong>
        </div>
        <div class="order-summary-row">
            <span>CGST (9%)</span>
            <strong><?= $money($cgstAmount) ?></strong>
        </div>
        <hr>
    <?php elseif ($gstAmount > 0 && $gstType === 'inter'): ?>
        <div class="order-summary-row">
            <span>IGST (18%)</span>
            <strong><?= $money($igstAmount) ?></strong>
        </div>
        <hr>
    <?php elseif ($gstAmount > 0): ?>
        <!-- Existing orders created before GST type was introduced. -->
        <div class="order-summary-row">
            <span>GST Amount (18%)</span>
            <strong><?= $money($gstAmount) ?></strong>
        </div>
        <hr>
    <?php endif; ?>

    <!-- FINAL ORDER AMOUNT -->

    <div class="order-summary-row total-row">

        <strong>Total Order Amount</strong>

        <strong>
            <?= $money($finalAmount) ?>
        </strong>

    </div>

    <?php if (!empty($order['remarks'])): ?>

        <hr>

        <div class="mt-3">

            <strong>Order Remarks</strong>

            <p class="text-secondary mt-2 mb-0" style="white-space: pre-wrap;"><?= htmlspecialchars(
                $order['remarks']
            ) ?></p>

        </div>

    <?php endif; ?>

</div>


<!-- ACTION BUTTONS -->

<div class="d-flex justify-content-end gap-3 mb-5">

    <a href="<?= BASE_URL ?>/orders" class="btn-outline-custom">

        <i class="fa-solid fa-arrow-left me-2"></i>
        Back to Orders

    </a>

    <!-- <button type="button"
            class="btn-primary-custom"
            onclick="window.print()">

        <i class="fa-solid fa-print me-2"></i>
        Print Order

    </button> -->

</div>


<style>
    @media print {

        .page-heading a,
        .page-heading button,
        .d-flex.justify-content-end,
        header,
        footer,
        .sidebar {
            display: none !important;
        }

        body {
            background: white !important;
        }

        .custom-card {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
            break-inside: avoid;
        }

        .table-responsive {
            overflow: visible !important;
        }
    }
</style>

<?php require __DIR__ . '/../layouts/footer.php'; ?>