<?php

require __DIR__ . '/../layouts/header.php';

$customers = $customers ?? [];
$products = $products ?? [];
$pricingSettings = $pricingSettings ?? [];
$errors = $errors ?? [];
$formData = $formData ?? [];

$oldItems = $formData['items'] ?? [];

if (empty($oldItems)) {
    $oldItems = [
        [
            'product_id' => '',
            'job_name' => '',
            'printing_side' => 'Front',
            'quantity' => 1
        ]
    ];
}

?>

<div class="page-heading">

    <div>
        <h1>Create Order</h1>
        <p>Add a new printing order with products and additional services</p>
    </div>

    <a href="<?= BASE_URL ?>/orders" class="btn-outline-custom">

        <i class="fa-solid fa-arrow-left me-2"></i>
        Back to Orders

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

<form method="POST" action="<?= BASE_URL ?>/orders/store" id="orderForm">

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <!-- CUSTOMER INFORMATION -->

    <div class="custom-card mb-4">

        <div class="card-title mb-4">

            <i class="fa-solid fa-user me-2"></i>
            Customer Information

        </div>

        <div class="row g-3">

            <div class="col-md-8">

                <label class="form-label">
                    Select Customer <span class="required">*</span>
                </label>

                <select name="customer_id" id="customerSelect" class="form-control-custom" required>

                    <option value="">Select Customer</option>

                    <?php foreach ($customers as $customer): ?>

                        <option value="<?= (int) $customer['id'] ?>" data-name="<?= htmlspecialchars(
                               $customer['customer_name'],
                               ENT_QUOTES
                           ) ?>" data-company="<?= htmlspecialchars(
                                $customer['company_name'] ?? '',
                                ENT_QUOTES
                            ) ?>" data-mobile="<?= htmlspecialchars(
                                 $customer['mobile_number'],
                                 ENT_QUOTES
                             ) ?>" data-address="<?= htmlspecialchars(
                                  $customer['address'],
                                  ENT_QUOTES
                              ) ?>" data-city="<?= htmlspecialchars(
                                   $customer['city'],
                                   ENT_QUOTES
                               ) ?>" data-gst="<?= htmlspecialchars(
                                    $customer['gst_number'] ?? '',
                                    ENT_QUOTES
                                ) ?>" <?= (
                                     ($formData['customer_id'] ?? '') ==
                                     $customer['id']
                                 ) ? 'selected' : '' ?>>

                            <?= htmlspecialchars(
                                $customer['customer_name']
                            ) ?>

                            <?= !empty($customer['company_name'])
                                ? ' - ' . htmlspecialchars(
                                    $customer['company_name']
                                )
                                : '' ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-4">

                <label class="form-label">Order Date</label>

                <input type="date" name="order_date" class="form-control-custom" value="<?= htmlspecialchars(
                    $formData['order_date'] ?? date('Y-m-d')
                ) ?>" required>

            </div>

        </div>

        <div class="customer-info-panel mt-4" id="customerInfo" style="display:none;">

            <div class="row g-3">

                <div class="col-md-3">
                    <small>Customer</small>
                    <strong id="infoName">-</strong>
                    <span id="infoCompany"></span>
                </div>

                <div class="col-md-2">
                    <small>Mobile Number</small>
                    <strong id="infoMobile">-</strong>
                </div>

                <div class="col-md-2">
                    <small>City</small>
                    <strong id="infoCity">-</strong>
                </div>

                <div class="col-md-3">
                    <small>Address / GST</small>
                    <strong id="infoAddress">-</strong>
                    <span id="infoGST"></span>
                </div>

                <!-- <div class="col-md-2">
                    <small>Previous Pending</small>
                    <strong class="text-danger">
                        Payment integration pending
                    </strong>
                </div> -->

            </div>

        </div>

    </div>


    <!-- ORDER ITEMS -->

    <div class="custom-card mb-4">

        <div class="d-flex justify-content-between
                    align-items-center mb-4">

            <div class="card-title mb-0">

                <i class="fa-solid fa-box-open me-2"></i>
                Order Details

            </div>

            <button type="button" class="btn-outline-custom" id="addItem">

                <i class="fa-solid fa-plus me-2"></i>
                Add Another Item

            </button>

        </div>

        <div class="table-responsive">

            <table class="custom-table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product Name</th>
                        <th>Job Name</th>
                        <th>Printing Side</th>
                        <th>Quantity</th>
                        <th>Unit Price (₹)</th>
                        <th>Amount (₹)</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody id="orderItems">

                    <?php foreach ($oldItems as $index => $item): ?>

                        <tr class="order-item">

                            <td class="row-number">
                                <?= $index + 1 ?>
                            </td>

                            <td>

                                <select name="items[<?= $index ?>][product_id]" class="form-control-custom product-select"
                                    required>

                                    <option value="">Select Product</option>

                                    <?php foreach ($products as $product): ?>

                                        <option value="<?= (int) $product['id'] ?>" data-front-price="<?= htmlspecialchars(
                                               (string) $product['price'],
                                               ENT_QUOTES,
                                               'UTF-8'
                                           ) ?>" data-front-back-price="<?= htmlspecialchars(
                                                (string) ($product['front_back_price'] ?? 0),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>" <?= (
                                                 ($item['product_id'] ?? '') == $product['id']
                                             ) ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($product['product_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </td>

                            <td>
                                <input
                                    type="text"
                                    name="items[<?= $index ?>][job_name]"
                                    class="form-control-custom job-name-input"
                                    maxlength="150"
                                    placeholder="Enter job name"
                                    value="<?= htmlspecialchars($item['job_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                >
                            </td>

                            <td>

                                <select name="items[<?= $index ?>][printing_side]" class="form-control-custom side-select"
                                    required>

                                    <?php foreach (
                                        ['Front', 'Front & Back']
                                        as $side
                                    ): ?>

                                        <option value="<?= $side ?>" <?= (
                                              ($item['printing_side'] ?? 'Front')
                                              === $side
                                          ) ? 'selected' : '' ?>>

                                            <?= $side ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </td>

                            <td>

                                <input type="number" name="items[<?= $index ?>][quantity]"
                                    class="form-control-custom quantity-input" min="1"
                                    value="<?= (int) ($item['quantity'] ?? 1) ?>" required>

                            </td>

                            <td>

                                <input type="text" class="form-control-custom unit-price" value="0.00" readonly>

                            </td>

                            <td>

                                <strong class="item-amount">
                                    ₹0.00
                                </strong>

                            </td>

                            <td>

                                <button type="button" class="action-btn remove-item" title="Remove Item">

                                    <i class="fa-solid fa-xmark"></i>

                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- ADDITIONAL SERVICES -->

    <div class="custom-card mb-4">

        <div class="card-title mb-4">

            <i class="fa-solid fa-gears me-2"></i>
            Additional Work

        </div>

        <div class="row g-4">

            <!-- HALF CUTTING -->

            <div class="col-lg-4">

                <div class="service-option-card">

                    <div class="form-check">

                        <input type="checkbox" class="form-check-input" name="half_cutting" value="1" id="halfCutting"
                            <?= !empty($formData['half_cutting'])
                                ? 'checked'
                                : '' ?>>

                        <label class="form-check-label" for="halfCutting">

                            <strong>Half Cutting</strong>

                        </label>

                    </div>

                    <small class="text-secondary">
                        Rate: ₹<?= number_format(
                            (float) ($pricingSettings['half_cutting'] ?? 0),
                            2
                        ) ?>
                    </small>

                </div>

            </div>


            <!-- LAMINATION -->

            <div class="col-lg-4">

                <div class="service-option-card">

                    <div class="form-check mb-3">

                        <input type="checkbox" class="form-check-input" name="lamination_enabled" value="1"
                            id="laminationEnabled" <?= !empty($formData['lamination_enabled'])
                                ? 'checked'
                                : '' ?>>

                        <label class="form-check-label" for="laminationEnabled">

                            <strong>Lamination</strong>

                        </label>

                    </div>

                    <div class="service-fields" id="laminationFields">

                        <label class="form-label">Lamination Type</label>

                        <select name="lamination_type" class="form-control-custom" id="laminationType">

                            <?php foreach (
                                ['Glossy', 'Matte', 'Velvet'] as $type
                            ): ?>

                                <?php
                                $laminationKey = 'lamination_' . strtolower($type);
                                $frontRate = (float) ($pricingSettings[$laminationKey] ?? 0);
                                $frontBackRate = (float) ($pricingSettings[$laminationKey . '_front_back'] ?? $frontRate);
                                ?>
                                <option value="<?= htmlspecialchars($type) ?>"
                                    data-front-rate="<?= htmlspecialchars((string) $frontRate) ?>"
                                    data-front-back-rate="<?= htmlspecialchars((string) $frontBackRate) ?>"
                                    <?= (($formData['lamination_type'] ?? 'Glossy') === $type) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($type) ?>
                                    (Front ₹<?= number_format($frontRate, 2) ?> /
                                    Front &amp; Back ₹<?= number_format($frontBackRate, 2) ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <label class="form-label mt-3">
                            Lamination Side
                        </label>

                        <select name="lamination_side" class="form-control-custom">

                            <?php foreach (
                                ['Front', 'Front & Back'] as $side
                            ): ?>

                                <option value="<?= $side ?>" <?= (
                                      ($formData['lamination_side'] ?? 'Front')
                                      === $side
                                  ) ? 'selected' : '' ?>>

                                    <?= $side ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

            </div>


            <!-- CREASING -->

            <div class="col-lg-4">

                <div class="service-option-card">

                    <label class="form-label">
                        <strong>Creasing</strong>
                    </label>

                    <select name="creasing_option" class="form-control-custom">

                        <option value="">No Creasing</option>

                        <option value="Option 1" <?= (
                            ($formData['creasing_option'] ?? '') === 'Option 1'
                        ) ? 'selected' : '' ?>>

                            1 (₹<?= number_format(
                                (float) ($pricingSettings['creasing_option_1'] ?? 0),
                                2
                            ) ?>)

                        </option>

                        <option value="Option 2" <?= (
                            ($formData['creasing_option'] ?? '') === 'Option 2'
                        ) ? 'selected' : '' ?>>

                            2 (₹<?= number_format(
                                (float) ($pricingSettings['creasing_option_2'] ?? 0),
                                2
                            ) ?>)

                        </option>

                    </select>

                </div>

            </div>

        </div>

    </div>


    <!-- ORDER SUMMARY -->


    <!-- ORDER SUMMARY -->

    <div class="custom-card mb-4">

        <div class="card-title mb-4">
            <i class="fa-solid fa-receipt me-2"></i>
            Order Summary
        </div>

        <div class="order-summary-row">
            <span>Product Amount</span>
            <strong id="productTotal">₹0.00</strong>
        </div>

        <div id="additionalBreakdown">

            <div class="order-summary-row">
                <span>Half Cutting</span>
                <strong id="halfCuttingTotal">₹0.00</strong>
            </div>

            <div class="order-summary-row">
                <span>Lamination</span>
                <strong id="laminationTotal">₹0.00</strong>
            </div>

            <div class="order-summary-row">
                <span>Creasing</span>
                <strong id="creasingTotal">₹0.00</strong>
            </div>

        </div>

        <!-- <div class="order-summary-row">
            <span>Additional Service Charges</span>
            <strong id="additionalTotal">₹0.00</strong>
        </div> -->

        <hr>

        <div class="order-summary-row total-row">
            <strong>Total Order Amount</strong>
            <strong id="grandTotal">₹0.00</strong>
        </div>
        <?php
            // Retain the selected tax mode when the form is redisplayed after validation.
            $selectedGstType = $formData['gst_type'] ?? (
                (($formData['gst_enabled'] ?? '0') === '1') ? 'intra' : 'none'
            );
            if (!in_array($selectedGstType, ['none', 'intra', 'inter'], true)) {
                $selectedGstType = 'none';
            }
        ?>
        <input type="hidden" name="gst_type" id="gstTypeInput" value="<?= htmlspecialchars($selectedGstType, ENT_QUOTES, 'UTF-8') ?>">

        <div class="mt-4 mb-3">
            <strong>GST Type (18%)</strong>
            <small class="text-secondary d-block mb-3">
                Choose SGST + CGST for intra-state supply, or IGST for inter-state supply.
            </small>

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="sgstToggle" <?= $selectedGstType === 'intra' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="sgstToggle">SGST 9%</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="cgstToggle" <?= $selectedGstType === 'intra' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="cgstToggle">CGST 9%</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="igstToggle" <?= $selectedGstType === 'inter' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="igstToggle">IGST 18%</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="order-summary-row" id="sgstSummaryRow" style="display:none;">
            <span>SGST (9%)</span>
            <strong id="sgstAmount">₹0.00</strong>
        </div>
        <div class="order-summary-row" id="cgstSummaryRow" style="display:none;">
            <span>CGST (9%)</span>
            <strong id="cgstAmount">₹0.00</strong>
        </div>
        <div class="order-summary-row" id="igstSummaryRow" style="display:none;">
            <span>IGST (18%)</span>
            <strong id="igstAmount">₹0.00</strong>
        </div>

        <hr>

        <div class="order-summary-row total-row">
            <strong>Final Payable Amount</strong>
            <strong id="finalPayable">₹0.00</strong>
        </div>
        <!-- <small class="text-secondary d-block mt-2">
            Charges are calculated automatically using the configured
            service rates and selected quantities.
        </small> -->

        <!-- <div class="mt-4">

            <label class="form-label">Order Remarks</label>

            <textarea name="remarks" class="form-control-custom" rows="3" maxlength="5000"
                placeholder="Add special instructions..."><?= htmlspecialchars(
                    $formData['remarks'] ?? ''
                ) ?></textarea>

        </div> -->

    </div>



    <!-- ACTION BUTTONS -->

    <div class="d-flex justify-content-end gap-3 mb-5">

        <a href="<?= BASE_URL ?>/orders" class="btn-outline-custom">
            Cancel
        </a>

        <button type="submit" class="btn-primary-custom">

            <i class="fa-solid fa-floppy-disk me-2"></i>
            Create Order

        </button>

    </div>

</form>



<script>
    document.addEventListener('DOMContentLoaded', function () {

        const itemsContainer = document.getElementById('orderItems');
        const addButton = document.getElementById('addItem');

        const customerSelect = document.getElementById('customerSelect');
        const customerInfo = document.getElementById('customerInfo');

        const halfCutting = document.getElementById('halfCutting');

        const laminationCheckbox =
            document.getElementById('laminationEnabled');

        const laminationFields =
            document.getElementById('laminationFields');

        const laminationType =
            document.getElementById('laminationType');

        const laminationSide =
            document.querySelector('[name="lamination_side"]');

        const creasingOption =
            document.querySelector('[name="creasing_option"]');

        const sgstToggle = document.getElementById('sgstToggle');
        const cgstToggle = document.getElementById('cgstToggle');
        const igstToggle = document.getElementById('igstToggle');
        const gstTypeInput = document.getElementById('gstTypeInput');

        // SGST and CGST always work as a pair. IGST is mutually exclusive.
        function setGstType(type) {
            const selected = ['none', 'intra', 'inter'].includes(type) ? type : 'none';
            gstTypeInput.value = selected;
            sgstToggle.checked = selected === 'intra';
            cgstToggle.checked = selected === 'intra';
            igstToggle.checked = selected === 'inter';
        }

        // Get actual pricing settings from PHP
        const pricing = <?= json_encode(
            $pricingSettings,
            JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_AMP |
            JSON_HEX_QUOT
        ) ?>;

        const money = (value) => {
            return '₹' + Number(value).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        };

        const getRate = (key) => {
            return Number(pricing[key] ?? 0);
        };

        // CUSTOMER INFORMATION
        function updateCustomer() {

            const option = customerSelect.selectedOptions[0];

            if (!option || !option.value) {
                customerInfo.style.display = 'none';
                return;
            }

            customerInfo.style.display = 'block';

            document.getElementById('infoName').textContent =
                option.dataset.name || '-';

            document.getElementById('infoCompany').textContent =
                option.dataset.company || '';

            document.getElementById('infoMobile').textContent =
                option.dataset.mobile || '-';

            document.getElementById('infoCity').textContent =
                option.dataset.city || '-';

            document.getElementById('infoAddress').textContent =
                option.dataset.address || '-';

            document.getElementById('infoGST').textContent =
                'GST: ' + (option.dataset.gst || 'Not provided');
        }

        // PRODUCT CALCULATION

        function calculateTotals() {

            let productTotal = 0;
            let totalQuantity = 0;

            const rows = itemsContainer.querySelectorAll('.order-item');

            // PRODUCT CALCULATION
            rows.forEach(row => {

                const productSelect = row.querySelector('.product-select');
                const quantityInput = row.querySelector('.quantity-input');
                const priceInput = row.querySelector('.unit-price');

                const option = productSelect.selectedOptions[0];

                const side = row.querySelector('.side-select').value;

                let price = 0;

                if (option && option.value) {

                    if (side === 'Front & Back') {
                        price = Number(option.dataset.frontBackPrice || 0);
                    } else {
                        price = Number(option.dataset.frontPrice || 0);
                    }
                }

                const quantity = Math.max(
                    0,
                    parseInt(quantityInput.value, 10) || 0
                );

                const amount = price * quantity;

                totalQuantity += quantity;
                productTotal += amount;

                priceInput.value = price.toFixed(2);

                row.querySelector('.item-amount').textContent =
                    money(amount);
            });

            // HALF CUTTING
            let halfCuttingAmount = 0;

            if (halfCutting.checked) {
                const halfCuttingRate = getRate('half_cutting');

                halfCuttingAmount = totalQuantity * halfCuttingRate;
            }

            // LAMINATION
            let laminationAmount = 0;

            if (laminationCheckbox.checked) {

                const type = laminationType.value;

                const priceKeys = {
                    'Glossy': 'lamination_glossy',
                    'Matte': 'lamination_matte',
                    'Velvet': 'lamination_velvet'
                };

                const basePriceKey = priceKeys[type];

                if (basePriceKey) {
                    // Back-only retains the existing Front rate for compatibility.
                    const priceKey = laminationSide.value === 'Front & Back'
                        ? basePriceKey + '_front_back'
                        : basePriceKey;

                    const rate = getRate(priceKey);
                    laminationAmount = totalQuantity * rate;
                }
            }

            // CREASING
            let creasingAmount = 0;

            const creasingPrices = {
                'Option 1': 'creasing_option_1',
                'Option 2': 'creasing_option_2'
            };

            if (
                creasingOption.value &&
                creasingPrices[creasingOption.value]
            ) {
                creasingAmount = getRate(
                    creasingPrices[creasingOption.value]
                );
            }

            // TOTAL ADDITIONAL CHARGES
            const additionalTotal =
                halfCuttingAmount +
                laminationAmount +
                creasingAmount;

            // TOTAL ORDER AMOUNT
            const grandTotal = productTotal + additionalTotal;

            // GST CALCULATION — SGST + CGST OR IGST (never both)
            const gstType = gstTypeInput.value;
            const gstAmount = gstType === 'intra'
                ? grandTotal * 0.18
                : (gstType === 'inter' ? grandTotal * 0.18 : 0);
            const sgstAmount = gstType === 'intra' ? gstAmount / 2 : 0;
            const cgstAmount = gstType === 'intra' ? gstAmount - sgstAmount : 0;
            const igstAmount = gstType === 'inter' ? gstAmount : 0;
            const finalPayable = grandTotal + gstAmount;

            // UPDATE ORDER SUMMARY
            document.getElementById('productTotal').textContent =
                money(productTotal);

            document.getElementById('halfCuttingTotal').textContent =
                money(halfCuttingAmount);

            document.getElementById('laminationTotal').textContent =
                money(laminationAmount);

            document.getElementById('creasingTotal').textContent =
                money(creasingAmount);

            document.getElementById('grandTotal').textContent =
                money(grandTotal);

            document.getElementById('sgstAmount').textContent = money(sgstAmount);
            document.getElementById('cgstAmount').textContent = money(cgstAmount);
            document.getElementById('igstAmount').textContent = money(igstAmount);
            document.getElementById('sgstSummaryRow').style.display = gstType === 'intra' ? 'flex' : 'none';
            document.getElementById('cgstSummaryRow').style.display = gstType === 'intra' ? 'flex' : 'none';
            document.getElementById('igstSummaryRow').style.display = gstType === 'inter' ? 'flex' : 'none';

            document.getElementById('finalPayable').textContent =
                money(finalPayable);
        }


        // RENUMBER PRODUCT ROWS
        function renumberRows() {

            itemsContainer.querySelectorAll('.order-item')
                .forEach((row, index) => {

                    row.querySelector('.row-number').textContent =
                        index + 1;

                    row.querySelectorAll('[name]').forEach(field => {

                        field.name = field.name.replace(
                            /items\[\d+\]/,
                            'items[' + index + ']'
                        );
                    });
                });
        }

        // BIND PRODUCT ROW EVENTS
        function bindRow(row) {

            const productSelect = row.querySelector('.product-select');
            const sideSelect = row.querySelector('.side-select');

            // Enable Front & Back only when this product has a valid price.
            function updatePrintingSideOptions() {
                const selectedProduct = productSelect.selectedOptions[0];
                const frontBackOption = Array.from(sideSelect.options)
                    .find(option => option.value === 'Front & Back');

                const frontBackPrice = Number(
                    selectedProduct?.dataset.frontBackPrice ?? 0
                );

                const frontBackAvailable =
                    Number.isFinite(frontBackPrice) && frontBackPrice > 0;

                if (frontBackOption) {
                    frontBackOption.disabled = !frontBackAvailable;
                }

                // Reset to Front if the selected product does not support Front & Back.
                if (!frontBackAvailable && sideSelect.value === 'Front & Back') {
                    sideSelect.value = 'Front';
                }
            }

            productSelect.addEventListener('change', function () {
                updatePrintingSideOptions();
                calculateTotals();
            });

            // Apply on initial load and for newly cloned rows.
            updatePrintingSideOptions();

            row.querySelector('.quantity-input')
                .addEventListener('input', calculateTotals);

            row.querySelector('.side-select')
                .addEventListener('change', calculateTotals);

            row.querySelector('.remove-item')
                .addEventListener('click', function () {

                    const rows =
                        itemsContainer.querySelectorAll('.order-item');

                    if (rows.length <= 1) {
                        alert('At least one product is required.');
                        return;
                    }

                    row.remove();

                    renumberRows();
                    calculateTotals();
                });
        }

        // ADD PRODUCT ROW
        addButton.addEventListener('click', function () {

            const firstRow =
                itemsContainer.querySelector('.order-item');

            const newRow = firstRow.cloneNode(true);

            newRow.querySelector('.product-select').value = '';
            newRow.querySelector('.job-name-input').value = '';
            newRow.querySelector('.side-select').value = 'Front';

            newRow.querySelector('.quantity-input').value = 1;

            newRow.querySelector('.unit-price').value = '0.00';

            newRow.querySelector('.item-amount').textContent =
                money(0);

            itemsContainer.appendChild(newRow);

            renumberRows();
            bindRow(newRow);
            calculateTotals();
        });

        // SERVICE EVENTS
        halfCutting.addEventListener('change', calculateTotals);

        laminationCheckbox.addEventListener('change', function () {

            laminationFields.style.display =
                this.checked ? 'block' : 'none';

            calculateTotals();
        });

        laminationType.addEventListener('change', calculateTotals);

        laminationSide.addEventListener('change', calculateTotals);

        creasingOption.addEventListener('change', calculateTotals);

        customerSelect.addEventListener('change', updateCustomer);

        sgstToggle.addEventListener('change', function () {
            setGstType(this.checked ? 'intra' : 'none');
            calculateTotals();
        });

        cgstToggle.addEventListener('change', function () {
            setGstType(this.checked ? 'intra' : 'none');
            calculateTotals();
        });

        igstToggle.addEventListener('change', function () {
            setGstType(this.checked ? 'inter' : 'none');
            calculateTotals();
        });

        // INITIALIZE
        setGstType(gstTypeInput.value);
        itemsContainer.querySelectorAll('.order-item')
            .forEach(bindRow);

        updateCustomer();

        laminationFields.style.display =
            laminationCheckbox.checked ? 'block' : 'none';

        calculateTotals();

    });
</script>


<?php require __DIR__ . '/../layouts/footer.php'; ?>