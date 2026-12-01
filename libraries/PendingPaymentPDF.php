<?php

require_once __DIR__ . '/fpdf/fpdf.php';

class PendingPaymentPDF extends FPDF
{
    public function __construct()
    {
        parent::__construct('P', 'mm', 'A4');

        $this->SetMargins(14, 14, 14);
        $this->SetAutoPageBreak(true, 18);

        $this->SetTitle('Pending Payment Statement');
        $this->SetAuthor('Sri Durga Digital Prints');
    }

    public function generatePendingStatement(array $customer, array $order): void
    {
        $this->AddPage();

        // --------------------------------
        // HEADER WITH COMPANY LOGO
        // --------------------------------

        $this->SetFillColor(0, 0, 0);
        $this->Rect(14, 14, 182, 32, 'F');

        $logoPath = dirname(__DIR__) .
            '/assets/images/durga-digital-prints-logo.png';

        if (file_exists($logoPath)) {
            $this->Image(
                $logoPath,
                18,
                17,
                26,
                26
            );
        }

        // Company name
        $this->SetTextColor(255, 255, 255);

        $this->SetFont('Arial', 'B', 17);
        $this->SetXY(49, 20);

        $this->Cell(
            140,
            9,
            'SRI DURGA DIGITAL PRINTS',
            0,
            1,
            'L'
        );

        // Document title
        $this->SetFont('Arial', '', 10);
        $this->SetXY(49, 31);

        $this->Cell(
            140,
            6,
            'PENDING PAYMENT STATEMENT',
            0,
            1,
            'L'
        );

        // --------------------------------
        // CUSTOMER & ORDER DETAILS
        // --------------------------------

        $this->SetY(53);
        $this->SetTextColor(0, 0, 0);

        $this->SetFont('Arial', 'B', 11);

        $this->Cell(90, 8, 'CUSTOMER DETAILS', 0, 0);
        $this->Cell(92, 8, 'ORDER DETAILS', 0, 1);

        $customerName = (string) (
            ($customer['company_name'] ?? '')
            ?: ($customer['customer_name'] ?? '')
        );

        $orderNumber = (string) (
            $order['order_number'] ?? ('#' . ($order['id'] ?? ''))
        );

        $email = (string) (
            $customer['email'] ?? $customer['email_id'] ?? '-'
        );

        $this->SetFont('Arial', '', 9.5);

        $this->Cell(
            90,
            7,
            $this->safe('Name: ' . $customerName),
            0,
            0
        );

        $this->Cell(
            92,
            7,
            $this->safe('Order ID: ' . $orderNumber),
            0,
            1
        );

        $this->Cell(
            90,
            7,
            $this->safe('Mobile: ' . ($customer['mobile_number'] ?? '-')),
            0,
            0
        );

        $this->Cell(
            92,
            7,
            $this->safe(
                'Order Date: ' . $this->formatDate($order['order_date'] ?? '')
            ),
            0,
            1
        );

        $this->Cell(
            90,
            7,
            $this->safe('Email: ' . $email),
            0,
            0
        );

        $this->Cell(
            92,
            7,
            $this->safe('City: ' . ($customer['city'] ?? '-')),
            0,
            1
        );

        $this->MultiCell(
            182,
            7,
            $this->safe('Address: ' . ($customer['address'] ?? '-')),
            0,
            'L'
        );

        $this->Ln(6);

        // --------------------------------
        // ORDER ITEMS
        // --------------------------------

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 11);

        $this->Cell(
            182,
            9,
            'ORDER ITEMS',
            0,
            1
        );

        // Table heading
        $this->SetFillColor(230, 230, 230);
        $this->SetDrawColor(0, 0, 0);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 9);

        $this->Cell(43, 9, 'Product Name', 1, 0, 'L', true);
        $this->Cell(54, 9, 'Job Name', 1, 0, 'L', true);
        $this->Cell(30, 9, 'Printing Side', 1, 0, 'C', true);
        $this->Cell(20, 9, 'Quantity', 1, 0, 'C', true);
        $this->Cell(35, 9, 'Amount (INR)', 1, 1, 'R', true);

        $items = $order['items'] ?? [];

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(0, 0, 0);

        if (empty($items)) {

            $this->Cell(
                182,
                9,
                'No product line items found for this order.',
                1,
                1,
                'L'
            );

        } else {

            foreach ($items as $item) {

                $product = $this->safe(
                    (string) ($item['product_name'] ?? '')
                );

                $job = $this->safe(
                    (string) ($item['job_name'] ?? '')
                );

                $side = $this->safe(
                    (string) ($item['printing_side'] ?? '')
                );

                $qty = (string) (int) ($item['quantity'] ?? 0);

                $amount = number_format(
                    (float) ($item['product_amount'] ?? 0),
                    2
                );

                $this->Cell(
                    43,
                    9,
                    $this->shortText($product, 24),
                    1,
                    0,
                    'L'
                );

                $this->Cell(
                    54,
                    9,
                    $this->shortText($job, 31),
                    1,
                    0,
                    'L'
                );

                $this->Cell(
                    30,
                    9,
                    $this->shortText($side, 17),
                    1,
                    0,
                    'C'
                );

                $this->Cell(
                    20,
                    9,
                    $qty,
                    1,
                    0,
                    'C'
                );

                $this->Cell(
                    35,
                    9,
                    $amount,
                    1,
                    1,
                    'R'
                );
            }
        }

        // --------------------------------
        // ADDITIONAL WORK
        // --------------------------------

        if (!empty($order['additional_work'])) {

            $this->Ln(7);

            $this->SetFont('Arial', 'B', 11);
            $this->SetTextColor(0, 0, 0);

            $this->Cell(
                182,
                8,
                'ADDITIONAL WORK',
                0,
                1
            );

            $this->SetFont('Arial', '', 9);

            foreach ($order['additional_work'] as $work) {

                $label = (string) (
                    ($work['option_name'] ?? '')
                    ?: ($work['service_type'] ?? 'Additional work')
                );

                if (!empty($work['service_side'])) {
                    $label .= ' (' . $work['service_side'] . ')';
                }

                $line = $label
                    . ' | Qty: ' . (int) ($work['quantity'] ?? 0)
                    . ' | INR ' . number_format(
                    (float) ($work['amount'] ?? 0),
                    2
                );

                $this->MultiCell(
                    182,
                    7,
                    $this->safe($line),
                    0,
                    'L'
                );
            }
        }

        // --------------------------------
        // AMOUNT SUMMARY
        // --------------------------------

        $payable = (float) ($order['bill_payable_amount'] ?? 0);

        $paid = (float) ($order['total_paid'] ?? 0);

        $pending = (float) (
            $order['pending_amount'] ?? max(0, $payable - $paid)
        );

        $this->Ln(12);

        // Payable amount
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);

        $this->Cell(
            125,
            9,
            'Order Payable Amount',
            0,
            0,
            'R'
        );

        $this->SetFont('Arial', 'B', 10);

        $this->Cell(
            57,
            9,
            'INR ' . number_format($payable, 2),
            0,
            1,
            'R'
        );

        // --------------------------------
        // PENDING AMOUNT
        // --------------------------------

        $this->Ln(2);

        $this->SetFillColor(235, 235, 235);
        $this->SetDrawColor(0, 0, 0);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 12);

        $this->Cell(
            125,
            13,
            'PENDING AMOUNT',
            1,
            0,
            'R',
            true
        );

        $this->Cell(
            57,
            13,
            'INR ' . number_format($pending, 2),
            1,
            1,
            'R',
            true
        );

        // --------------------------------
        // FOOTER MESSAGE
        // --------------------------------

        $this->Ln(12);

        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'I', 9);



        // --------------------------------
        // GENERATED DATE
        // --------------------------------

        $this->SetY(12);

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(0, 0, 0);

        $this->Cell(
            182,
            6,
            $this->safe('Generated on ' . date('d-m-Y h:i A')),
            0,
            0,
            'R'
        );
    }
    // -------------------------------------------------
// CONSOLIDATED PENDING PAYMENT STATEMENT
// -------------------------------------------------

    public function generateConsolidatedPendingStatement(
        array $customer,
        array $orders
    ): void {
        $this->AddPage();

        // Company logo and document heading appear only on the first page.
        $this->drawConsolidatedHeader();

        // CUSTOMER DETAILS
        $this->SetY(53);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 11);
        $this->Cell(182, 8, 'CUSTOMER DETAILS', 0, 1);

        $customerName = (string) (
            ($customer['company_name'] ?? '')
            ?: ($customer['customer_name'] ?? '-')
        );

        $this->SetFont('Arial', '', 9.5);
        $this->Cell(
            90,
            7,
            $this->safe('Name: ' . $customerName),
            0,
            0
        );
        $this->Cell(
            92,
            7,
            $this->safe('Mobile: ' . ($customer['mobile_number'] ?? '-')),
            0,
            1
        );

        $email = (string) ($customer['email_id'] ?? $customer['email'] ?? '-');
        $this->Cell(
            90,
            7,
            $this->safe('Email: ' . $email),
            0,
            0
        );
        $this->Cell(
            92,
            7,
            $this->safe('City: ' . ($customer['city'] ?? '-')),
            0,
            1
        );

        $this->MultiCell(
            182,
            7,
            $this->safe('Address: ' . ($customer['address'] ?? '-')),
            0,
            'L'
        );

        $this->Ln(5);

        // ONE CONTINUOUS TABLE FOR ALL PENDING ORDERS
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(182, 9, 'PENDING ORDER ITEMS', 0, 1);
        $this->drawConsolidatedItemsHeader();

        $grandPending = 0.0;
        $hasRows = false;

        foreach ($orders as $order) {
            $pending = (float) ($order['pending_amount'] ?? 0);

            if ($pending <= 0.009) {
                continue;
            }

            $grandPending += $pending;

            // Additional work belongs to the order, not an individual product.
            // Show it once on the first product row to avoid duplicate amounts.
            $additionalWorkParts = [];

            foreach (($order['additional_work'] ?? []) as $work) {
                $label = (string) (
                    ($work['option_name'] ?? '')
                    ?: ($work['service_type'] ?? 'Additional work')
                );

                if (!empty($work['service_side'])) {
                    $label .= ' (' . $work['service_side'] . ')';
                }

                $label .= ' x' . (int) ($work['quantity'] ?? 0);
                $label .= ' - INR ' . number_format(
                    (float) ($work['amount'] ?? 0),
                    2
                );

                $additionalWorkParts[] = $label;
            }

            $additionalWorkText = !empty($additionalWorkParts)
                ? implode('; ', $additionalWorkParts)
                : '-';

            $items = $order['items'] ?? [];

            if (empty($items)) {
                $items = [
                    [
                        'product_name' => '-',
                        'job_name' => '-',
                        'printing_side' => '-',
                        'quantity' => 0,
                        'product_amount' => 0
                    ]
                ];
            }

            $firstRowForOrder = true;

            foreach ($items as $item) {
                // Keep enough space for the next row. On later pages, repeat
                // only the table headings; do not repeat the company logo.
                if ($this->GetY() > 268) {
                    $this->AddPage();
                    $this->drawConsolidatedItemsHeader();
                }

                $product = $this->safe(
                    (string) ($item['product_name'] ?? '-')
                );
                $additional = $firstRowForOrder
                    ? $this->safe($additionalWorkText)
                    : '-';
                $job = $this->safe(
                    (string) ($item['job_name'] ?? '-')
                );
                $side = $this->safe(
                    (string) ($item['printing_side'] ?? '-')
                );
                $quantity = (string) (int) ($item['quantity'] ?? 0);
                $amount = number_format(
                    (float) ($item['product_amount'] ?? 0),
                    2
                );

                // Keep each row at a consistent height and prevent text from
                // spilling into neighbouring columns.
                $this->SetFont('Arial', '', 8);
                $this->SetTextColor(0, 0, 0);

                $this->Cell(32, 9, $this->shortText($product, 20), 1, 0, 'L');
                $this->Cell(48, 9, $this->shortText($additional, 34), 1, 0, 'L');
                $this->Cell(34, 9, $this->shortText($job, 22), 1, 0, 'L');
                $this->Cell(28, 9, $this->shortText($side, 17), 1, 0, 'C');
                $this->Cell(16, 9, $quantity, 1, 0, 'C');
                $this->Cell(24, 9, $amount, 1, 1, 'R');

                $firstRowForOrder = false;
                $hasRows = true;
            }
        }

        if (!$hasRows) {
            $this->SetFont('Arial', '', 9);
            $this->Cell(182, 9, 'No pending order items found.', 1, 1, 'L');
        }

        // TOTAL PENDING AMOUNT - calculated from the saved order balances.
        if ($this->GetY() > 250) {
            $this->AddPage();
        } else {
            $this->Ln(8);
        }

        $this->SetFillColor(220, 220, 220);
        $this->SetDrawColor(0, 0, 0);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 12);

        $this->Cell(
            125,
            13,
            'TOTAL PENDING AMOUNT',
            1,
            0,
            'R',
            true
        );
        $this->Cell(
            57,
            13,
            'INR ' . number_format($grandPending, 2),
            1,
            1,
            'R',
            true
        );

        $this->Ln(10);
        $this->SetFont('Arial', 'I', 9);
        $this->SetTextColor(0, 0, 0);
        $this->MultiCell(
            182,
            6,
            $this->safe(
                'This statement contains all currently pending orders. '
                . 'Please contact Sri Durga Digital Prints if you have already made these payments.'
            ),
            0,
            'L'
        );

        $this->Ln(4);
        $this->SetFont('Arial', '', 8);
        $this->Cell(
            182,
            6,
            $this->safe('Generated on ' . date('d-m-Y h:i A')),
            0,
            0,
            'R'
        );
    }

    // -------------------------------------------------
// CONSOLIDATED PDF HEADER
// -------------------------------------------------

    private function drawConsolidatedHeader(): void
    {
        $this->SetFillColor(0, 0, 0);
        $this->Rect(14, 14, 182, 32, 'F');

        $logoPath = dirname(__DIR__) .
            '/assets/images/durga-digital-prints-logo.png';

        if (file_exists($logoPath)) {
            $this->Image(
                $logoPath,
                18,
                17,
                26,
                26
            );
        }

        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 17);
        $this->SetXY(49, 20);
        $this->Cell(
            140,
            9,
            'SRI DURGA DIGITAL PRINTS',
            0,
            1,
            'L'
        );

        $this->SetFont('Arial', '', 10);
        $this->SetXY(49, 31);
        $this->Cell(
            140,
            6,
            'CONSOLIDATED PENDING STATEMENT',
            0,
            1,
            'L'
        );

        $this->SetY(53);
    }

    private function drawConsolidatedItemsHeader(): void
    {
        $this->SetFillColor(230, 230, 230);
        $this->SetDrawColor(0, 0, 0);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Arial', 'B', 8);

        // Total width: 182 mm (A4 width minus left/right margins).
        $this->Cell(32, 9, 'Product Name', 1, 0, 'L', true);
        $this->Cell(48, 9, 'Additional Work', 1, 0, 'L', true);
        $this->Cell(34, 9, 'Job Name', 1, 0, 'L', true);
        $this->Cell(28, 9, 'Printing Side', 1, 0, 'C', true);
        $this->Cell(16, 9, 'Quantity', 1, 0, 'C', true);
        $this->Cell(24, 9, 'Amount (INR)', 1, 1, 'R', true);
    }

    // --------------------------------
    // HELPER FUNCTIONS
    // --------------------------------

    private function safe(string $value): string
    {
        $value = str_replace(
            ["\r", "\n", "\t"],
            ' ',
            $value
        );

        $converted = iconv(
            'UTF-8',
            'windows-1252//TRANSLIT//IGNORE',
            $value
        );

        return $converted === false ? $value : $converted;
    }

    private function shortText(string $value, int $limit): string
    {
        if (strlen($value) <= $limit) {
            return $value;
        }

        return substr($value, 0, max(1, $limit - 3)) . '...';
    }

    private function formatDate(string $date): string
    {
        if ($date === '') {
            return '-';
        }

        $timestamp = strtotime($date);

        return $timestamp ? date('d-m-Y', $timestamp) : '-';
    }
}
