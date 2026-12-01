<?php
require __DIR__ . '/../layouts/header.php';

$customerId = (int) $customer['id'];

function customerDisplay($value)
{
    return htmlspecialchars(
        (string) ($value ?: 'Not provided'),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<style>
    /* CUSTOMER DETAILS */

    .customer-profile-icon {
        width: 55px;
        height: 55px;
        border-radius: 15px;
        background: var(--primary-light);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
    }

    .details-label {
        color: var(--muted);
        font-size: 11px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .customer-details-card>.row p {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 0;
        overflow-wrap: anywhere;
    }
</style>
<div class="page-heading">

    <div>
        <h1>Customer Details</h1>
        <p>View registered customer information</p>
    </div>

    <a href="<?= BASE_URL ?>/customers/edit?id=<?= $customerId ?>" class="btn-primary-custom">

        <i class="fa-solid fa-pen me-2"></i>
        Edit Customer

    </a>

</div>

<div class="custom-card customer-details-card">

    <div class="d-flex align-items-center gap-3 mb-4">

        <div class="customer-profile-icon">
            <i class="fa-solid fa-building"></i>
        </div>

        <div>
            <h4 class="mb-1">
                <?= customerDisplay($customer['customer_name']) ?>
            </h4>

            <small class="text-secondary">
                Customer ID:
                CUST-<?= str_pad($customerId, 4, '0', STR_PAD_LEFT) ?>
            </small>
        </div>

    </div>

    <hr>

    <div class="row g-4 mt-2">

        <div class="col-md-6">
            <label class="details-label">Customer Name</label>
            <p><?= customerDisplay($customer['customer_name']) ?></p>
        </div>

        <div class="col-md-6">
            <label class="details-label">Company Name</label>
            <p><?= customerDisplay($customer['company_name']) ?></p>
        </div>

        <div class="col-md-6">
            <label class="details-label">Mobile Number</label>
            <p><?= customerDisplay($customer['mobile_number']) ?></p>
        </div>

        <div class="col-md-6">
            <label class="details-label">Email ID</label>
            <p><?= customerDisplay($customer['email_id']) ?></p>
        </div>

        <div class="col-md-6">
            <label class="details-label">GST Number</label>
            <p><?= customerDisplay($customer['gst_number']) ?></p>
        </div>

        <div class="col-md-6">
            <label class="details-label">City</label>
            <p><?= customerDisplay($customer['city']) ?></p>
        </div>

        <div class="col-12">
            <label class="details-label">Address</label>
            <p><?= nl2br(customerDisplay($customer['address'])) ?></p>
        </div>

    </div>

    <!-- <div class="d-flex flex-wrap gap-2 mt-3">
        <a href="<?= BASE_URL ?>/customer-bills/gst?customer_id=<?= $customerId ?>" target="_blank" rel="noopener"
            class="btn-primary-custom">
            <i class="fa-solid fa-file-invoice me-2"></i> Generate GST Bill
        </a>
        <a href="<?= BASE_URL ?>/customer-bills/cash?customer_id=<?= $customerId ?>" target="_blank" rel="noopener"
            class="btn-outline-custom">
            <i class="fa-solid fa-receipt me-2"></i> Generate Without GST Bill
        </a>
    </div> -->

    <hr>

    <!-- CUSTOMER SUMMARY -->

    <div class="row g-3">

        <!-- TOTAL ORDERS -->

        <div class="col-md-4">

            <div class="custom-card">

                <small class="text-secondary">
                    Total Orders
                </small>

                <h4 class="mt-2 mb-1">
                    <?= number_format($summary['total_orders'] ?? 0) ?>
                </h4>

                <small class="text-secondary">
                    Total orders placed
                </small>

            </div>

        </div>


        <!-- TOTAL PAID -->

        <div class="col-md-4">

            <div class="custom-card">

                <small class="text-secondary">
                    Total Paid
                </small>

                <h4 class="mt-2 mb-1 text-success">

                    ₹
                    <?= number_format(
                        (float) ($summary['total_paid'] ?? 0),
                        2
                    ) ?>

                </h4>

                <small class="text-secondary">
                    Total payments received
                </small>

            </div>

        </div>


        <!-- PENDING BALANCE -->

        <div class="col-md-4">

            <div class="custom-card">

                <small class="text-secondary">
                    Pending Balance
                </small>

                <h4 class="mt-2 mb-1 <?= ($summary['pending_balance'] ?? 0) > 0
                    ? 'text-danger'
                    : 'text-success' ?>">

                    ₹
                    <?= number_format(
                        (float) ($summary['pending_balance'] ?? 0),
                        2
                    ) ?>

                </h4>

                <small class="text-secondary">
                    Remaining outstanding amount
                </small>

            </div>

        </div>

    </div>

    <hr class="my-4">

    <?php
    // Display only orders with a real outstanding balance.
    $pendingOrders = array_values(array_filter(
        $orders ?? [],
        static fn($order) => (float) ($order['pending_amount'] ?? 0) > 0.009
    ));
    ?>

    <!-- PENDING ORDERS -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">

        <div>
            <h5 class="mb-1">Pending Orders</h5>

            <small class="text-secondary">
                Only orders with an outstanding balance are shown here.
                Download one PDF containing all pending orders.
            </small>
        </div>

        <div class="d-flex align-items-center gap-2">

            <span class="status-badge">
                <?= count($pendingOrders) ?> Pending
            </span>

            <?php if (!empty($pendingOrders)): ?>

                <a href="<?= BASE_URL ?>/customer-bills/pending-pdf?customer_id=<?= $customerId ?>"
                    class="btn-primary-custom" target="_blank" rel="noopener">
                    <i class="fa-solid fa-file-pdf me-2"></i>
                    Download All Pending PDF
                </a>

            <?php endif; ?>

        </div>

    </div>

    <?php if (empty($pendingOrders)): ?>
        <div class="text-secondary py-3">There are no pending orders for this customer.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <!-- <th>Order ID</th> -->
                        <th>Product Name</th>
                        <th>Job Name</th>
                        <th>Order Date</th>
                        <th class="text-end">Pending Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingOrders as $billOrder): ?>
                        <?php
                        $productNames = [];
                        $jobNames = [];

                        foreach (($billOrder['items'] ?? []) as $billItem) {
                            $productName = trim((string) ($billItem['product_name'] ?? ''));
                            $jobName = trim((string) ($billItem['job_name'] ?? ''));

                            if ($productName !== '' && !in_array($productName, $productNames, true)) {
                                $productNames[] = $productName;
                            }
                            if ($jobName !== '' && !in_array($jobName, $jobNames, true)) {
                                $jobNames[] = $jobName;
                            }
                        }

                        $orderId = (int) ($billOrder['id'] ?? 0);
                        ?>
                        <tr>
                            <!-- <td class="fw-semibold">
                                <?= customerDisplay($billOrder['order_number'] ?? ('#' . $orderId)) ?>
                            </td> -->
                            <td><?= !empty($productNames) ? customerDisplay(implode(', ', $productNames)) : '—' ?></td>
                            <td><?= !empty($jobNames) ? customerDisplay(implode(', ', $jobNames)) : '—' ?></td>
                            <td>
                                <?= !empty($billOrder['order_date']) ? date('d M Y', strtotime($billOrder['order_date'])) : '—' ?>
                            </td>
                            <td class="text-end text-danger fw-semibold">
                                ₹<?= number_format((float) $billOrder['pending_amount'], 2) ?>
                            </td>
                            
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="mt-4">
        <a href="<?= BASE_URL ?>/customers" class="btn-outline-custom">
            Back to Customers
        </a>
    </div>

</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>