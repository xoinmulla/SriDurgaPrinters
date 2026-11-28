
<?php
require __DIR__ . '/../layouts/header.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$formData = $formData ?? [];
$errors = $errors ?? [];

$currentAmount = (float)$payment['amount_paid'];
?>

<div class="page-heading">

    <div>
        <h1>Edit Payment</h1>

        <p>
            <?= htmlspecialchars($payment['payment_number']) ?>
        </p>
    </div>

    <a href="<?= BASE_URL ?>/payments/view?id=<?= (int)$payment['id'] ?>"
       class="btn-outline-custom">

        <i class="fa-solid fa-arrow-left me-2"></i>
        Back to Payment

    </a>

</div>


<?php if (!empty($errors)): ?>

    <div class="alert alert-danger">

        <ul class="mb-0">

            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>

        </ul>

    </div>

<?php endif; ?>


<form method="POST"
      action="<?= BASE_URL ?>/payments/update">

    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <input type="hidden"
           name="id"
           value="<?= (int)$payment['id'] ?>">


    <div class="custom-card mb-4">

        <h5 class="card-title mb-4">
            Payment Information
        </h5>

        <div class="row g-3">

            <div class="col-md-6">

                <label class="form-label">Payment Number</label>

                <input type="text"
                       class="form-control-custom"
                       value="<?= htmlspecialchars(
                           $payment['payment_number']
                       ) ?>"
                       readonly>

            </div>

            <div class="col-md-6">

                <label class="form-label">Order Number</label>

                <input type="text"
                       class="form-control-custom"
                       value="<?= htmlspecialchars(
                           $payment['order_number']
                       ) ?>"
                       readonly>

            </div>

            <div class="col-md-6">

                <label class="form-label">Customer Name</label>

                <input type="text"
                       class="form-control-custom"
                       value="<?= htmlspecialchars(
                           $payment['customer_name']
                       ) ?>"
                       readonly>

            </div>

            <div class="col-md-6">

                <label class="form-label">GST Status</label>

                <input type="text"
                       class="form-control-custom"
                       value="<?= htmlspecialchars(
                           $payment['gst_status']
                       ) ?>"
                       readonly>

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Payment Date *
                </label>

                <input type="date"
                       name="payment_date"
                       class="form-control-custom"
                       value="<?= htmlspecialchars(
                           $formData['payment_date'] ??
                           $payment['payment_date']
                       ) ?>"
                       required>

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Payment Mode *
                </label>

                <select name="payment_mode"
                        class="form-control-custom"
                        required>

                    <?php foreach (
                        ['Cash', 'UPI', 'Bank Transfer', 'Card'] as $mode
                    ): ?>

                        <option value="<?= $mode ?>"
                            <?= (
                                ($formData['payment_mode'] ??
                                $payment['payment_mode']) === $mode
                            ) ? 'selected' : '' ?>>

                            <?= $mode ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Amount Received (₹) *
                </label>

                <input type="number"
                       name="amount_paid"
                       class="form-control-custom"
                       min="0.01"
                       step="0.01"
                       value="<?= htmlspecialchars(
                           $formData['amount_paid'] ??
                           $currentAmount
                       ) ?>"
                       required>

            </div>

            <div class="col-md-6">

                <label class="form-label">GST Amount</label>

                <input type="text"
                       class="form-control-custom"
                       value="₹<?= number_format(
                           (float)$payment['gst_amount'], 2
                       ) ?>"
                       readonly>

            </div>

            <div class="col-md-12">

                <label class="form-label">Remarks</label>

                <textarea name="remarks"
                          class="form-control-custom"
                          rows="4"
                          maxlength="5000"><?= htmlspecialchars(
                              $formData['remarks'] ??
                              $payment['remarks'] ??
                              ''
                          ) ?></textarea>

            </div>

        </div>

    </div>


    <div class="custom-card mb-4">

        <h6 class="card-title mb-3">
            Transaction Safety
        </h6>

        <p class="text-secondary mb-0">
            Changes to this payment will be recorded in the
            Payment Modification History. The original payment
            number and order association will remain unchanged.
        </p>

    </div>


    <div class="d-flex justify-content-end gap-3 mb-5">

        <a href="<?= BASE_URL ?>/payments"
           class="btn-outline-custom">
            Cancel
        </a>

        <button type="submit"
                class="btn-primary-custom">

            <i class="fa-solid fa-floppy-disk me-2"></i>
            Update Payment

        </button>

    </div>

</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
