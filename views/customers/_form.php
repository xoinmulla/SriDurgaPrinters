
<?php
$customer = $customer ?? [];
$errors = $errors ?? [];

function customerValue($customer, $field)
{
    return htmlspecialchars(
        (string)($customer[$field] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function customerError($errors, $field)
{
    if (isset($errors[$field])) {
        return '<small class="field-error">' .
            htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') .
            '</small>';
    }

    return '';
}
?>

<form method="POST"
      action="<?= BASE_URL . $formAction ?>"
      class="customer-form">

    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <?php if (!empty($customer['id'])): ?>

        <input type="hidden"
               name="id"
               value="<?= (int)$customer['id'] ?>">

    <?php endif; ?>

    <div class="custom-card">

        <div class="card-title">
            <i class="fa-solid fa-user me-2"></i>
            Customer Information
        </div>

        <div class="row g-4">

            <!-- Customer Name -->

            <div class="col-md-6">

                <label class="form-label">
                    Customer Name <span class="required">*</span>
                </label>

                <input type="text"
                       name="customer_name"
                       class="form-control-custom"
                       placeholder="Enter customer name"
                       value="<?= customerValue($customer, 'customer_name') ?>"
                       maxlength="150"
                       required>

                <?= customerError($errors, 'customer_name') ?>

            </div>

            <!-- Company Name -->

            <div class="col-md-6">

                <label class="form-label">
                    Company Name
                </label>

                <input type="text"
                       name="company_name"
                       class="form-control-custom"
                       placeholder="Enter company name"
                       value="<?= customerValue($customer, 'company_name') ?>"
                       maxlength="150">

            </div>

            <!-- Mobile -->

            <div class="col-md-6">

                <label class="form-label">
                    Mobile Number <span class="required">*</span>
                </label>

                <input type="tel"
                       name="mobile_number"
                       class="form-control-custom"
                       placeholder="Enter mobile number"
                       value="<?= customerValue($customer, 'mobile_number') ?>"
                       maxlength="20"
                       required>

                <?= customerError($errors, 'mobile_number') ?>

            </div>

            <!-- Email -->

            <div class="col-md-6">

                <label class="form-label">
                    Email ID <span class="required">*</span>
                </label>

                <input type="email"
                       name="email_id"
                       class="form-control-custom"
                       placeholder="Enter email address"
                       value="<?= customerValue($customer, 'email_id') ?>"
                       maxlength="150">

                <?= customerError($errors, 'email_id') ?>

            </div>

            <!-- GST -->

            <div class="col-md-6">

                <label class="form-label">
                    GST Number
                </label>

                <input type="text"
                       name="gst_number"
                       class="form-control-custom"
                       placeholder="Enter GST number"
                       value="<?= customerValue($customer, 'gst_number') ?>"
                       maxlength="30">

            </div>

            <!-- City -->

            <div class="col-md-6">

                <label class="form-label">
                    City <span class="required">*</span>
                </label>

                <input type="text"
                       name="city"
                       class="form-control-custom"
                       placeholder="Enter city"
                       value="<?= customerValue($customer, 'city') ?>"
                       maxlength="100"
                       required>

                <?= customerError($errors, 'city') ?>

            </div>

            <!-- Address -->

            <div class="col-12">

                <label class="form-label">
                    Address <span class="required">*</span>
                </label>

                <textarea name="address"
                          class="form-control-custom"
                          rows="3"
                          placeholder="Enter complete address"
                          required><?= customerValue($customer, 'address') ?></textarea>

                <?= customerError($errors, 'address') ?>

            </div>

        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">

            <a href="<?= BASE_URL ?>/customers"
               class="btn-outline-custom">
                Cancel
            </a>

            <button type="submit"
                    class="btn-primary-custom">

                <i class="fa-solid fa-floppy-disk me-2"></i>

                <?= htmlspecialchars($submitLabel) ?>

            </button>

        </div>

    </div>

</form>
