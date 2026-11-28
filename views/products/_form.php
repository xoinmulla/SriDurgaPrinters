
<?php

$product = $product ?? [];
$errors = $errors ?? [];

?>

<form method="POST"
      action="<?= BASE_URL . $formAction ?>">

    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <?php if (!empty($product['id'])): ?>
        <input type="hidden"
               name="id"
               value="<?= (int)$product['id'] ?>">
    <?php endif; ?>

    <div class="custom-card">

        <div class="card-title mb-4">
            <i class="fa-solid fa-box-open me-2"></i>
            Product Information
        </div>

        <div class="row g-4">

            <div class="col-md-6">

                <label class="form-label">
                    Product Name <span class="required">*</span>
                </label>

                <input type="text"
                       name="product_name"
                       class="form-control-custom"
                       placeholder="Enter product name"
                       value="<?= htmlspecialchars(
                           $product['product_name'] ?? '',
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>"
                       maxlength="150"
                       required>

                <?php if (isset($errors['product_name'])): ?>
                    <small class="field-error">
                        <?= htmlspecialchars($errors['product_name']) ?>
                    </small>
                <?php endif; ?>

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Product Price (₹) <span class="required">*</span>
                </label>

                <input type="number"
                       name="price"
                       class="form-control-custom"
                       placeholder="Enter product price"
                       value="<?= htmlspecialchars(
                           (string)($product['price'] ?? ''),
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>"
                       min="0"
                       max="99999999.99"
                       step="0.01"
                       required>

                <?php if (isset($errors['price'])): ?>
                    <small class="field-error">
                        <?= htmlspecialchars($errors['price']) ?>
                    </small>
                <?php endif; ?>

            </div>

        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">

            <a href="<?= BASE_URL ?>/products"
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
