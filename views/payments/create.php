<?php
require __DIR__ . '/../layouts/header.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$settings = $settings ?? [];
$errors = $errors ?? [];
$formData = $formData ?? [];

$gstRate = 18;

?>

<div class="page-heading">

    <div>
        <h1>Record Payment</h1>
        <p>Record full or partial payment against an order</p>
    </div>

    <a href="<?= BASE_URL ?>/payments" class="btn-outline-custom">

        <i class="fa-solid fa-arrow-left me-2"></i>
        Back to Payments

    </a>

</div>


<?php if (!empty($errors)): ?>

    <div class="alert alert-danger">

        <strong>Please correct the following:</strong>

        <ul class="mb-0 mt-2">

            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>

        </ul>

    </div>

<?php endif; ?>


<form method="POST" action="<?= BASE_URL ?>/payments/store" id="paymentForm">

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">


    <!-- ORDER INFORMATION -->

    <div class="custom-card mb-4">

        <h5 class="card-title mb-4">

            <i class="fa-solid fa-file-invoice me-2"></i>
            Order Information

        </h5>

        <div class="row g-3">

            <div class="col-md-8">

                <label class="form-label">
                    Select Order <span class="required">*</span>
                </label>

                <select name="order_id" id="orderSelect" class="form-control-custom" required>

                    <option value="">Select Order</option>

                    <?php foreach ($orders as $order): ?>

                        <?php
                        $pending = max(
                            0,
                            (float) $order['payable_amount'] -
                            (float) $order['total_paid']
                        );
                        ?>

                        <?php
                        $companyName = trim((string) ($order['company_name'] ?? ''));
                        $customerName = trim((string) ($order['customer_name'] ?? ''));
                        $pendingLabel = max(
                            0,
                            (float) $order['payable_amount'] -
                            (float) $order['total_paid']
                        );

                        // Show company name first; retain customer and order details for identification.
                        $customerLabel = $companyName !== ''
                            ? $companyName . ($customerName !== '' ? ' - ' . $customerName : '')
                            : $customerName;

                        $optionLabel = $customerLabel .
                            ' | ' . $order['order_number'] .
                            ' (₹' . number_format($pendingLabel, 2) . ' pending)';
                        ?>

                        <option value="<?= (int) $order['id'] ?>"
                            data-order="<?= htmlspecialchars($order['order_number'], ENT_QUOTES) ?>"
                            data-customer="<?= htmlspecialchars($order['customer_name'], ENT_QUOTES) ?>"
                            data-company="<?= htmlspecialchars($order['company_name'] ?? '', ENT_QUOTES) ?>"
                            data-mobile="<?= htmlspecialchars($order['mobile_number'], ENT_QUOTES) ?>"
                            data-amount="<?= (float) $order['total_amount'] ?>"
                            data-paid="<?= (float) $order['total_paid'] ?>" data-pending="<?= $pendingLabel ?>"
                            data-payable="<?= (float) $order['payable_amount'] ?>"
                            data-gst-status="<?= htmlspecialchars($order['gst_status'] ?? 'No', ENT_QUOTES) ?>"
                            data-gst-rate="<?= (float) ($order['gst_rate'] ?? 0) ?>"
                            data-gst-amount="<?= (float) ($order['gst_amount'] ?? 0) ?>" <?= (($formData['order_id'] ?? '') == $order['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($optionLabel, ENT_QUOTES, 'UTF-8') ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-4">

                <label class="form-label">Payment Date</label>

                <input type="date" name="payment_date" class="form-control-custom" value="<?= htmlspecialchars(
                    $formData['payment_date'] ?? date('Y-m-d')
                ) ?>" required>

            </div>

        </div>


        <div class="customer-info-panel mt-4" id="orderInformation" style="display:none;">

            <div class="row g-3">

                <div class="col-md-3">

                    <small>Order Number</small>

                    <strong id="infoOrder">-</strong>

                </div>

                <div class="col-md-3">

                    <small>Customer Name</small>

                    <strong id="infoCustomer">-</strong>

                    <span id="infoCompany"></span>

                </div>

                <div class="col-md-3">

                    <small>Mobile Number</small>

                    <strong id="infoMobile">-</strong>

                </div>

                <div class="col-md-3">

                    <small>Order Amount</small>

                    <strong id="infoAmount">₹0.00</strong>

                </div>

            </div>

        </div>

    </div>


    <!-- PAYMENT DETAILS -->

    <div class="custom-card mb-4">

        <h5 class="card-title mb-4">

            <i class="fa-solid fa-wallet me-2"></i>
            Payment Details

        </h5>


        <div class="row g-3">




            <div class="col-md-4">

                <label class="form-label">
                    Payment Mode <span class="required">*</span>
                </label>

                <select name="payment_mode" class="form-control-custom" required>

                    <option value="">Select Payment Mode</option>

                    <?php foreach (
                        ['Cash', 'UPI', 'Bank Transfer', 'Card'] as $mode
                    ): ?>

                        <option value="<?= $mode ?>" <?= (
                              ($formData['payment_mode'] ?? '') === $mode
                          ) ? 'selected' : '' ?>>

                            <?= $mode ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="col-md-4">

                <label class="form-label">
                    Amount Received (₹) <span class="required">*</span>
                </label>

                <input type="number" name="amount_paid" id="amountPaid" class="form-control-custom" min="0.01"
                    step="0.01" value="<?= htmlspecialchars(
                        $formData['amount_paid'] ?? ''
                    ) ?>" placeholder="Enter amount received" required>

            </div>


            <div class="col-md-4">

                <label class="form-label">
                    Remaining Balance (₹)
                </label>

                <input type="text" id="pendingAmount" class="form-control-custom" readonly value="₹0.00">

            </div>


            <!-- <div class="col-md-12">

                <label class="form-label">Remarks</label>

                <textarea name="remarks" class="form-control-custom" rows="3" maxlength="5000"
                    placeholder="Enter payment remarks..."><?= htmlspecialchars(
                        $formData['remarks'] ?? ''
                    ) ?></textarea>

            </div> -->

        </div>

    </div>


    <!-- PAYMENT SUMMARY -->

    <div class="custom-card mb-4">

        <h5 class="card-title mb-4">
            <i class="fa-solid fa-receipt me-2"></i>
            Payment Summary
        </h5>

        <div class="order-summary-row">
            <span>Order Amount</span>
            <strong id="summaryOrder">₹0.00</strong>
        </div>

        <div class="order-summary-row">
            <span>Total Payable</span>
            <strong id="summaryPayable">₹0.00</strong>
        </div>

        <div class="order-summary-row">
            <span>Previously Paid</span>
            <strong id="summaryPrevious">₹0.00</strong>
        </div>

        <div class="order-summary-row">
            <span>Current Payment</span>
            <strong id="summaryCurrent">₹0.00</strong>
        </div>

        <hr>

        <div class="order-summary-row total-row">
            <strong>Pending Balance</strong>
            <strong id="summaryPending">₹0.00</strong>
        </div>

    </div>


    <div class="d-flex justify-content-end gap-3 mb-5">

        <a href="<?= BASE_URL ?>/payments" class="btn-outline-custom">
            Cancel
        </a>

        <button type="submit" class="btn-primary-custom" id="submitPayment">

            <i class="fa-solid fa-floppy-disk me-2"></i>
            Save Payment

        </button>

    </div>

</form>


<script>


    document.addEventListener('DOMContentLoaded', function () {

        const orderSelect = document.getElementById('orderSelect');
        const amountPaid = document.getElementById('amountPaid');

        const money = value => '₹' + Number(value).toLocaleString(
            'en-IN',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );

        function resetSummary() {

            document.getElementById('orderInformation').style.display = 'none';

            document.getElementById('summaryOrder').textContent = money(0);
            document.getElementById('summaryPayable').textContent = money(0);
            document.getElementById('summaryPrevious').textContent = money(0);
            document.getElementById('summaryCurrent').textContent = money(0);
            document.getElementById('summaryPending').textContent = money(0);

            document.getElementById('pendingAmount').value = money(0);

            document.getElementById('submitPayment').disabled = true;
        }

        function calculate() {

            const selected = orderSelect.selectedOptions[0];

            if (!selected || !selected.value) {
                resetSummary();
                return;
            }

            const orderAmount = Number(selected.dataset.amount) || 0;
            const payable = Number(selected.dataset.payable) || orderAmount;
            const previousPaid = Number(selected.dataset.paid) || 0;

            const pending = Math.max(0, payable - previousPaid);

            const current = Number(amountPaid.value) || 0;
            const remaining = Math.max(0, pending - current);

            document.getElementById('infoOrder').textContent =
                selected.dataset.order || '-';

            document.getElementById('infoCustomer').textContent =
                selected.dataset.customer || '-';

            document.getElementById('infoCompany').textContent =
                selected.dataset.company || '';

            document.getElementById('infoMobile').textContent =
                selected.dataset.mobile || '-';

            document.getElementById('infoAmount').textContent =
                money(orderAmount);

            document.getElementById('orderInformation').style.display = 'block';

            document.getElementById('summaryOrder').textContent =
                money(orderAmount);

            document.getElementById('summaryPayable').textContent =
                money(payable);

            document.getElementById('summaryPrevious').textContent =
                money(previousPaid);

            document.getElementById('summaryCurrent').textContent =
                money(current);

            document.getElementById('summaryPending').textContent =
                money(remaining);

            document.getElementById('pendingAmount').value =
                money(remaining);

            document.getElementById('submitPayment').disabled =
                current <= 0 ||
                current > pending + 0.009 ||
                pending <= 0.009;
        }

        orderSelect.addEventListener('change', calculate);
        amountPaid.addEventListener('input', calculate);

        calculate();

    });


</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>