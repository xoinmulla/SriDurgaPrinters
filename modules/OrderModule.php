<?php

class OrderModule
{
    private OrderOps $orderOps;

    public function __construct(OrderOps $orderOps)
    {
        $this->orderOps = $orderOps;
    }

    /**
     * Validate and prepare a new order.
     */

    public function validateOrder($input)
    {
        $errors = [];
        $items = [];
        $additionalWork = [];

        // CUSTOMER VALIDATION
        $customerId = filter_var(
            $input['customer_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $customer = null;

        if (!$customerId || $customerId <= 0) {
            $errors['customer_id'] = 'Please select a customer.';
        } else {
            $customer = $this->orderOps->getCustomerById($customerId);

            if (!$customer) {
                $errors['customer_id'] = 'Customer not found.';
            }
        }

        // DATE VALIDATION
        $orderDate = $input['order_date'] ?? date('Y-m-d');

        $date = DateTime::createFromFormat('!Y-m-d', $orderDate);

        if (!$date || $date->format('Y-m-d') !== $orderDate) {
            $errors['order_date'] = 'Invalid order date.';
        }

        // PRODUCT VALIDATION
        $submittedItems = $input['items'] ?? [];

        if (!is_array($submittedItems) || empty($submittedItems)) {
            $errors['items'] = 'Add at least one product.';
            $submittedItems = [];
        }

        $productAmount = 0;
        $totalQuantity = 0;

        foreach ($submittedItems as $index => $row) {

            if (!is_array($row)) {
                $errors["items.$index"] = 'Invalid product entry.';
                continue;
            }

            $productId = filter_var(
                $row['product_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $quantity = filter_var(
                $row['quantity'] ?? null,
                FILTER_VALIDATE_INT
            );

            $printingSide = $row['printing_side'] ?? '';

            if (!$productId || $productId <= 0) {
                $errors["items.$index.product_id"] = 'Select a product.';
                continue;
            }

            if (!$quantity || $quantity <= 0 || $quantity > 1000000) {
                $errors["items.$index.quantity"] = 'Enter a valid quantity.';
                continue;
            }

            if (
                !in_array(
                    $printingSide,
                    ['Front', 'Back', 'Front & Back'],
                    true
                )
            ) {
                $errors["items.$index.printing_side"] =
                    'Select a valid printing side.';
                continue;
            }

            $product = $this->orderOps->getProductById($productId);

            if (!$product) {
                $errors["items.$index.product_id"] =
                    'Product not found or inactive.';
                continue;
            }

            // Front & Back is available only when this product has
            // a separately configured price greater than zero.
            // This server-side check also prevents bypassing the UI restriction.
            if (
                $printingSide === 'Front & Back' &&
                (float) ($product['front_back_price'] ?? 0) <= 0
            ) {
                $errors["items.$index.printing_side"] =
                    'Front & Back printing is not available for this product.';
                continue;
            }

            // Always use database price, never browser price.
            if ($printingSide === 'Front') {

                $unitPrice = (float) $product['price'];

            } elseif ($printingSide === 'Front & Back') {

                $unitPrice = (float) $product['front_back_price'];

            } else {

                // Back-only printing retains the existing Front price
                // until a separate Back price is introduced.
                $unitPrice = (float) $product['price'];
            }

            if (!is_finite($unitPrice) || $unitPrice < 0) {
                $errors["items.$index.price"] = 'Invalid product price.';
                continue;
            }

            // Job name is optional and belongs to this individual order item.
            $jobName = trim((string) ($row['job_name'] ?? ''));

            $jobNameLength = function_exists('mb_strlen')
                ? mb_strlen($jobName, 'UTF-8')
                : strlen($jobName);

            if ($jobNameLength > 150) {
                $errors["items.$index.job_name"] =
                    'Job Name cannot exceed 150 characters.';
                continue;
            }

            $amount = round($quantity * $unitPrice, 2);

            $productAmount += $amount;
            $totalQuantity += $quantity;

            $items[] = [
                'product_id' => (int) $product['id'],
                'product_name' => $product['product_name'],
                'job_name' => $jobName,
                'printing_side' => $printingSide,
                'quantity' => $quantity,
                'unit_price' => number_format($unitPrice, 2, '.', ''),
                'product_amount' => number_format($amount, 2, '.', '')
            ];
        }

        // PRICING SETTINGS
        $pricing = $this->orderOps->getPricingSettings();

        $requiredPricing = [
            'half_cutting',
            'lamination_glossy',
            'lamination_glossy_front_back',
            'lamination_matte',
            'lamination_matte_front_back',
            'lamination_velvet',
            'lamination_velvet_front_back',
            'creasing_option_1',
            'creasing_option_2'
        ];

        foreach ($requiredPricing as $key) {

            if (
                !isset($pricing[$key]) ||
                !is_numeric($pricing[$key]) ||
                !is_finite((float) $pricing[$key]) ||
                (float) $pricing[$key] < 0
            ) {
                $errors['pricing'] =
                    'Invalid or missing pricing setting: ' . $key;
            }
        }

        // Initialize additional charges
        $halfCuttingAmount = 0;
        $laminationAmount = 0;
        $creasingAmount = 0;

        // HALF CUTTING: TOTAL QUANTITY × RATE
        $halfCutting = ($input['half_cutting'] ?? '0') === '1';

        if ($halfCutting && isset($pricing['half_cutting'])) {

            $rate = (float) $pricing['half_cutting'];

            $halfCuttingAmount = round(
                $totalQuantity * $rate,
                2
            );

            $additionalWork[] = [
                'service_type' => 'half_cutting',
                'option_name' => 'Half Cutting',
                'service_side' => null,
                'quantity' => $totalQuantity,
                'unit_price' => $rate,
                'amount' => $halfCuttingAmount
            ];
        }

        // LAMINATION: TOTAL QUANTITY × RATE × SIDE MULTIPLIER
        $laminationEnabled =
            ($input['lamination_enabled'] ?? '0') === '1';

        if ($laminationEnabled) {

            $laminationType = $input['lamination_type'] ?? '';
            $laminationSide = $input['lamination_side'] ?? '';

            $laminationPrices = [
                'Glossy' => 'lamination_glossy',
                'Matte' => 'lamination_matte',
                'Velvet' => 'lamination_velvet'
            ];

            if (!isset($laminationPrices[$laminationType])) {

                $errors['lamination_type'] =
                    'Select a valid lamination type.';

            } elseif (
                !in_array(
                    $laminationSide,
                    ['Front', 'Back', 'Front & Back'],
                    true
                )
            ) {

                $errors['lamination_side'] =
                    'Select a valid lamination side.';

            } else {

                $priceKey = $laminationPrices[$laminationType];

                // Existing setting remains the Front rate.
                // Front & Back uses its own separately configured rate.
                if ($laminationSide === 'Front & Back') {
                    $priceKey .= '_front_back';
                }

                if (isset($pricing[$priceKey])) {

                    $rate = (float) $pricing[$priceKey];

                    $laminationAmount = round(
                        $totalQuantity * $rate,
                        2
                    );

                    $additionalWork[] = [
                        'service_type' => 'lamination',
                        'option_name' => $laminationType,
                        'service_side' => $laminationSide,
                        'quantity' => $totalQuantity,
                        'unit_price' => $rate,
                        'amount' => $laminationAmount
                    ];
                }
            }
        }

        // CREASING: FIXED PER ORDER
        $creasingOption = $input['creasing_option'] ?? '';

        if ($creasingOption !== '') {

            $creasingPrices = [
                'Option 1' => 'creasing_option_1',
                'Option 2' => 'creasing_option_2'
            ];

            if (!isset($creasingPrices[$creasingOption])) {

                $errors['creasing_option'] =
                    'Select a valid creasing option.';

            } else {

                $priceKey = $creasingPrices[$creasingOption];

                if (isset($pricing[$priceKey])) {

                    $creasingAmount = round(
                        (float) $pricing[$priceKey],
                        2
                    );

                    $additionalWork[] = [
                        'service_type' => 'creasing',
                        'option_name' => $creasingOption,
                        'service_side' => null,
                        'quantity' => null,
                        'unit_price' => $creasingAmount,
                        'amount' => $creasingAmount
                    ];
                }
            }
        }

        // FINAL ORDER CALCULATION
        $productAmount = round($productAmount, 2);

        $additionalAmount = round(
            $halfCuttingAmount +
            $laminationAmount +
            $creasingAmount,
            2
        );

        $totalAmount = round(
            $productAmount + $additionalAmount,
            2
        );

        // GST CALCULATION — ORDER LEVEL
        // 'intra' = SGST 9% + CGST 9%; 'inter' = IGST 18%; 'none' = no GST.
        $gstType = $input['gst_type'] ?? null;

        // Backward compatibility for any older form still submitting gst_enabled.
        if ($gstType === null) {
            $gstType = (($input['gst_enabled'] ?? '0') === '1') ? 'intra' : 'none';
        }

        if (!in_array($gstType, ['none', 'intra', 'inter'], true)) {
            $errors['gst_type'] = 'Select a valid GST type.';
            $gstType = 'none';
        }

        $gstEnabled = $gstType !== 'none';
        $gstRate = $gstEnabled ? 18.00 : 0.00;
        $gstAmount = $gstEnabled
            ? round($totalAmount * $gstRate / 100, 2)
            : 0.00;

        $sgstAmount = $gstType === 'intra' ? round($gstAmount / 2, 2) : 0.00;
        $cgstAmount = $gstType === 'intra' ? round($gstAmount - $sgstAmount, 2) : 0.00;
        $igstAmount = $gstType === 'inter' ? $gstAmount : 0.00;

        $payableAmount = round($totalAmount + $gstAmount, 2);

        // REMARKS
        $remarks = trim($input['remarks'] ?? '');

        if (strlen($remarks) > 5000) {
            $errors['remarks'] =
                'Remarks cannot exceed 5000 characters.';
        }

        // FINAL RESPONSE
        return [
            'errors' => $errors,

            'data' => [
                'customer_id' => $customerId,
                'order_date' => $orderDate,
                'order_number' => $this->orderOps->generateOrderNumber(),

                'product_amount' => $productAmount,
                'half_cutting_amount' => $halfCuttingAmount,
                'lamination_amount' => $laminationAmount,
                'creasing_amount' => $creasingAmount,
                'total_amount' => $totalAmount,

                'calculation_status' => 'calculated',
                'remarks' => $remarks,
                'gst_status' => $gstEnabled ? 1 : 0,
                'gst_type' => $gstType,
                'gst_rate' => $gstRate,
                'gst_amount' => $gstAmount,
                'payable_amount' => $payableAmount,
            ],

            'items' => $items,

            'additionalWork' => $additionalWork,

            'summary' => [
                'total_quantity' => $totalQuantity,
                'product_amount' => $productAmount,
                'half_cutting_amount' => $halfCuttingAmount,
                'lamination_amount' => $laminationAmount,
                'creasing_amount' => $creasingAmount,
                'additional_amount' => $additionalAmount,
                'total_amount' => $totalAmount,
                'gst_status' => $gstEnabled ? 1 : 0,
                'gst_type' => $gstType,
                'gst_rate' => $gstRate,
                'gst_amount' => $gstAmount,
                'sgst_amount' => $sgstAmount,
                'cgst_amount' => $cgstAmount,
                'igst_amount' => $igstAmount,
                'payable_amount' => $payableAmount
            ]
        ];
    }

}
