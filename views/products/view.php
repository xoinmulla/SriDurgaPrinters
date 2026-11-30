<?php
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-heading">

    <div>
        <h1>Product Details</h1>
        <p>View product information and pricing</p>
    </div>

    <a href="<?= BASE_URL ?>/products/edit?id=<?= (int) $product['id'] ?>" class="btn-primary-custom">

        <i class="fa-solid fa-pen me-2"></i>
        Edit Product

    </a>

</div>

<div class="custom-card" style="max-width: 850px;">

    <div class="d-flex align-items-center gap-3 mb-4">

        <div class="customer-profile-icon">
            <i class="fa-solid fa-box-open"></i>
        </div>

        <div>
            <h4 class="mb-1">
                <?= htmlspecialchars($product['product_name']) ?>
            </h4>

            <small class="text-secondary">
                Product ID: PROD-<?= str_pad(
                    $product['id'],
                    4,
                    '0',
                    STR_PAD_LEFT
                ) ?>
            </small>
        </div>

    </div>

    <hr>

    <div class="row g-4 mt-2">

        <div class="col-md-6">

            <label class="details-label">Product Name</label>

            <p>
                <?= htmlspecialchars($product['product_name']) ?>
            </p>

        </div>

        <div class="col-md-6">

            <label class="details-label">Product Price</label>

            <h4 class="text-success">

                <?php if ($product['price'] !== null): ?>

                    ₹<?= number_format((float) $product['price'], 2) ?>

                <?php else: ?>

                    Price not set

                <?php endif; ?>

            </h4>

        </div>

        <div class="col-md-6">

            <label class="details-label">Front & Back Price</label>

            <h4 class="text-success">
                <?php if ($product['front_back_price'] !== null): ?>
                    ₹
                    <?= number_format(
                        (float) $product['front_back_price'],
                        2
                    ) ?>
                <?php else: ?>
                    Price not set
                <?php endif; ?>
            </h4>

        </div>

        <div class="col-md-6">

            <label class="details-label">Status</label>

            <p><?= htmlspecialchars(ucfirst($product['status'])) ?></p>

        </div>

        <div class="col-md-6">

            <label class="details-label">Created On</label>

            <p>
                <?= htmlspecialchars($product['created_at']) ?>
            </p>

        </div>

    </div>

    <hr>

    <a href="<?= BASE_URL ?>/products" class="btn-outline-custom">
        Back to Products
    </a>

</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>