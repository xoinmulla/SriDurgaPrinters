<?php
require __DIR__ . '/../layouts/header.php';

$products = $products ?? [];
?>

<style>
    .product-row {
        cursor: pointer;
        transition: background-color 0.2s ease;
    }

    .product-row:hover {
        background-color: #f5f1ff;
    }

    .product-edit-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 13px;
        border: 1px solid var(--primary);
        border-radius: 7px;
        color: var(--primary);
        background: transparent;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        transition: all 0.2s ease;
    }

    .product-edit-btn:hover {
        background: var(--primary);
        color: #fff;
    }
</style>

<div class="page-heading">

    <div>
        <h1>Products</h1>
        <p>Manage printing products and their prices</p>
    </div>

    <a href="<?= BASE_URL ?>/products/create" class="btn-primary-custom">
        <i class="fa-solid fa-plus me-2"></i>
        Add Product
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

<div class="row g-4">

    <!-- PRODUCT LIST -->

    <div class="col-lg-8">

        <div class="custom-card h-100">

            <div class="d-flex justify-content-between
                        align-items-center mb-4">

                <h5 class="card-title mb-0">
                    Product List
                </h5>

                <span class="status-badge balance-zero">
                    <?= (int) $totalProducts ?> Products
                </span>

            </div>

            <!-- SEARCH -->

            <form method="GET" action="<?= BASE_URL ?>/products" class="mb-4">

                <input type="text" name="q" class="form-control-custom" placeholder="Search products..."
                    value="<?= htmlspecialchars($search ?? '') ?>">

            </form>

            <!-- PRODUCT TABLE -->

            <div class="table-responsive">

                <table class="custom-table">

                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>Product Name</th>
                            <th>Front Price (₹)</th>
                            <th>Front & Back Price (₹)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($products)): ?>

                            <?php foreach ($products as $index => $product): ?>

                                <?php
                                $productId = (int) $product['id'];

                                $viewUrl = BASE_URL .
                                    '/products/view?id=' . $productId;

                                $editUrl = BASE_URL .
                                    '/products/edit?id=' . $productId;
                                ?>

                                <tr class="product-row" data-view-url="<?= htmlspecialchars(
                                    $viewUrl,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>" tabindex="0" role="link" aria-label="View product <?= htmlspecialchars(
                                     $product['product_name'],
                                     ENT_QUOTES,
                                     'UTF-8'
                                 ) ?>">

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars(
                                                $product['product_name']
                                            ) ?>
                                        </strong>
                                    </td>

                                    <td>

                                        <?php if ($product['price'] !== null): ?>

                                            ₹<?= number_format(
                                                (float) $product['price'],
                                                2
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-secondary">
                                                Not set
                                            </span>

                                        <?php endif; ?>

                                    </td>
                                    <td>
                                        <?php if ($product['front_back_price'] !== null): ?>
                                            ₹
                                            <?= number_format(
                                                (float) $product['front_back_price'],
                                                2
                                            ) ?>
                                        <?php else: ?>
                                            <span class="text-secondary">Not set</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>

                                        <a href="<?= htmlspecialchars($editUrl) ?>" class="product-edit-btn"
                                            title="Edit Product">

                                            <i class="fa-solid fa-pen"></i>
                                            Edit

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    No products found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- PRICING SETTINGS -->

    <div class="col-lg-4">

        <div class="custom-card pricing-settings-card">

            <div class="d-flex align-items-center gap-2 mb-4">

                <div class="pricing-icon">
                    <i class="fa-solid fa-sliders"></i>
                </div>

                <div>
                    <h5 class="card-title mb-1">
                        Pricing Settings
                    </h5>

                    <small class="text-secondary">
                        Manage additional service charges
                    </small>
                </div>

            </div>

            <form method="POST" action="<?= BASE_URL ?>/products/pricing">

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <!-- HALF CUTTING -->

                <div class="pricing-section">

                    <div class="pricing-section-heading">

                        <i class="fa-solid fa-scissors"></i>

                        <strong>Half-Cutting Charge</strong>

                    </div>

                    <?php
                    $currentHalfCutting = (float) (
                        $pricingSettings['half_cutting'] ?? 0
                    );
                    ?>

                    <div class="pricing-row">

                        <label>Half Cutting</label>

                        <select name="half_cutting" class="form-control-custom" required>

                            <option value="0" <?= $currentHalfCutting == 0 ? 'selected' : '' ?>>
                                None (₹0)
                            </option>

                            <option value="5" <?= $currentHalfCutting == 5 ? 'selected' : '' ?>>
                                ₹5
                            </option>

                            <?php if (
                                $currentHalfCutting != 0 &&
                                $currentHalfCutting != 5
                            ): ?>

                                <option value="<?= htmlspecialchars(
                                    (string) $currentHalfCutting
                                ) ?>" selected>

                                    Existing Rate (₹<?= number_format(
                                        $currentHalfCutting,
                                        2
                                    ) ?>)

                                </option>

                            <?php endif; ?>

                        </select>

                    </div>

                </div>

                <!-- LAMINATION -->

                <div class="pricing-section">

                    <div class="pricing-section-heading">

                        <i class="fa-solid fa-layer-group"></i>

                        <strong>Lamination Price</strong>

                    </div>

                    <small class="text-secondary">
                        Configure prices for each lamination type
                    </small>
                    <br>
                    <br>

                    <?php
                    $laminations = [
                        'Glossy' => 'lamination_glossy',
                        'Matte' => 'lamination_matte',
                        'Velvet' => 'lamination_velvet'
                    ];
                    ?>

                    <div class="row g-2 mb-2">
                        <div class="col-4"><small class="text-secondary fw-semibold">Type</small></div>
                        <div class="col-4"><small class="text-secondary fw-semibold">Front Price (₹)</small></div>
                        <div class="col-4"><small class="text-secondary fw-semibold">Front &amp; Back (₹)</small></div>
                    </div>

                    <?php foreach ($laminations as $label => $key): ?>
                        <div class="row g-2 align-items-center mb-3">
                            <div class="col-4">
                                <label class="mb-0 fw-semibold"><?= htmlspecialchars($label) ?></label>
                            </div>
                            <div class="col-4">
                                <div class="pricing-input">
                                    <span>₹</span>
                                    <input type="number" name="<?= htmlspecialchars($key) ?>"
                                        value="<?= htmlspecialchars((string) ($pricingSettings[$key] ?? 0)) ?>" min="0"
                                        step="0.01" required>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="pricing-input">
                                    <span>₹</span>
                                    <input type="number" name="<?= htmlspecialchars($key . '_front_back') ?>"
                                        value="<?= htmlspecialchars((string) ($pricingSettings[$key . '_front_back'] ?? 0)) ?>"
                                        min="0" step="0.01" required>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                </div>

                <!-- CREASING -->

                <div class="pricing-section">

                    <div class="pricing-section-heading">

                        <i class="fa-solid fa-lines-leaning"></i>

                        <strong>Creasing Options</strong>

                    </div>

                    <?php
                    $creasing = [
                        '1' => 'creasing_option_1',
                        '2' => 'creasing_option_2'
                    ];
                    ?>

                    <?php foreach ($creasing as $label => $key): ?>

                        <div class="pricing-row">

                            <label><?= $label ?></label>

                            <div class="pricing-input">

                                <span>₹</span>

                                <input type="number" name="<?= $key ?>" value="<?= htmlspecialchars(
                                      (string) $pricingSettings[$key]
                                  ) ?>" min="0" step="0.01" required>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <button type="submit" class="btn-primary-custom w-100 mt-3">

                    <i class="fa-solid fa-floppy-disk me-2"></i>
                    Save All Pricing

                </button>

            </form>

        </div>

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const productRows = document.querySelectorAll('.product-row');

        productRows.forEach(function (row) {

            row.addEventListener('click', function (event) {

                // Do not navigate when an interactive element is clicked.
                if (event.target.closest('a, button, input, select, textarea')) {
                    return;
                }

                window.location.href = row.dataset.viewUrl;

            });

            // Keyboard accessibility: Enter or Space opens product details.
            row.addEventListener('keydown', function (event) {

                if (event.key === 'Enter' || event.key === ' ') {

                    event.preventDefault();

                    window.location.href = row.dataset.viewUrl;

                }

            });

        });

    });
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>