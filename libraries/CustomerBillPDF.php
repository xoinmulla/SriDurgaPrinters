<?php

require_once __DIR__ . '/fpdf/fpdf.php';

/**
 * Prints the user's supplied bill artwork as the page background and overlays
 * the consolidated customer/order data in the blank fields.
 * The original image artwork is not recreated or modified.
 */
class CustomerBillPDF extends FPDF
{
    private string $billType;
    private string $templatePath;
    private float $pageW;
    private float $pageH;
    private int $rowsPerPage;
    private int $rowIndex = 0;
    private array $columns = [];

    public function __construct(string $billType)
    {
        $this->billType = $billType === 'gst' ? 'gst' : 'cash';
        $root = dirname(__DIR__);
        $this->templatePath = $root . '/assets/images/bills/' .
            ($this->billType === 'gst' ? 'gst-bill-template.jpg' : 'cash-bill-template.jpg');

        if (!is_file($this->templatePath)) {
            throw new RuntimeException('Bill template image is missing: ' . $this->templatePath);
        }

        if ($this->billType === 'gst') {
            $this->pageW = 210.0;
            $this->pageH = 295.7;
            $this->rowsPerPage = 12;
        } else {
            $this->pageW = 190.0;
            $this->pageH = 296.5;
            $this->rowsPerPage = 18;
        }

        parent::__construct('P', 'mm', [$this->pageW, $this->pageH]);
        $this->SetMargins(0, 0, 0);
        $this->SetAutoPageBreak(false);
        $this->SetTitle('Sri Durga Printers Customer Bill');
        $this->SetAuthor('Sri Durga Digital Prints');
    }

    public function generateBill(array $customer, array $rows, array $totals): void
    {
        $this->AddBillPage($customer, false);

        foreach ($rows as $row) {
            if ($this->rowIndex >= $this->rowsPerPage) {
                $this->AddBillPage($customer, true);
            }
            $this->drawItemRow($row, $this->rowIndex);
            $this->rowIndex++;
        }

        $this->drawTotals($customer, $totals);
    }

    private function AddBillPage(array $customer, bool $continuation): void
    {
        $this->AddPage();
        $this->Image($this->templatePath, 0, 0, $this->pageW, $this->pageH);
        $this->rowIndex = 0;
        $this->SetTextColor(35, 35, 35);
        $this->SetFont('Arial', '', 8);

        if ($this->billType === 'cash') {
            $this->writeAt(16.5, 58.0, 90, 4.5, $this->cleanText($customer['company_name'] ?: $customer['customer_name']), 8, 'B');
            $this->writeAt(16.5, 68.3, 90, 4.5, $this->cleanText($customer['address'] ?? '') . ', ' . $this->cleanText($customer['city'] ?? ''), 7, '');
            $this->writeAt(135.0, 58.0, 44, 4.5, $this->billNumber((int) $customer['id']), 8, 'B');
            $this->writeAt(135.0, 68.3, 44, 4.5, date('d-m-Y'), 8, 'B');
            if ($continuation) {
                $this->writeAt(16.5, 72.0, 100, 3.5, 'Continued', 6, '');
            }
        } else {
            $this->writeAt(11.0, 47.5, 135, 5.0, $this->cleanText($customer['company_name'] ?: $customer['customer_name']), 9, 'B');
            $this->writeAt(11.0, 61.5, 135, 4.0, $this->cleanText($customer['address'] ?? '') . ', ' . $this->cleanText($customer['city'] ?? ''), 7, '');
            // Cover the sample bill number printed in the template, then place the generated number.
            $this->SetFillColor(255, 255, 255);
            $this->Rect(164.0, 43.5, 31.0, 7.0, 'F');
            $this->writeAt(164.5, 45.0, 30.0, 5.0, $this->billNumber((int) $customer['id']), 8, 'B', [210, 45, 35]);
            $this->writeAt(152.0, 58.5, 45, 4.0, date('d-m-Y'), 8, '');
            $this->writeAt(10.5, 70.0, 140, 4.0, $this->cleanText($customer['gst_number'] ?? ''), 7, '');
            if ($continuation) {
                $this->writeAt(10.0, 75.5, 90, 3.5, 'Continued', 6, '');
            }
        }
    }

    private function drawItemRow(array $row, int $index): void
    {
        $isOrder = ($row['kind'] ?? '') === 'order';
        $this->SetFont('Arial', $isOrder ? 'B' : '', $isOrder ? 7 : 7.5);
        $this->SetTextColor($isOrder ? 105 : 35, $isOrder ? 45 : 35, $isOrder ? 35 : 35);

        if ($this->billType === 'cash') {
            $y = 78.8 + ($index * 10.35);
            $this->writeAt(13.0, $y, 11.5, 4.0, $isOrder ? '' : (string) ($index + 1), 7, '');
            $this->writeAt(25.0, $y, 51.0, 4.0, $this->cleanText($row['description'] ?? ''), $isOrder ? 6.5 : 7.2, $isOrder ? 'B' : '');
            $this->writeAt(77.0, $y, 14.0, 4.0, (string) ($row['quantity'] ?? ''), 7, 'C');
            $this->writeAt(91.5, $y, 15.0, 4.0, $this->money($row['rate'] ?? ''), 7, 'C');
            $this->writeAt(106.5, $y, 18.0, 4.0, $this->money($row['amount'] ?? ''), 7, 'C');
        } else {
            $y = 82.0 + ($index * 9.0);
            $this->writeAt(9.0, $y, 9.0, 4.0, $isOrder ? '' : (string) ($index + 1), 7, 'C');
            $this->writeAt(19.5, $y, 95.0, 4.0, $this->cleanText($row['description'] ?? ''), $isOrder ? 6.5 : 7.2, $isOrder ? 'B' : '');
            // HSN code is not present in the supplied products/order schema, so this cell stays blank.
            $this->writeAt(132.0, $y, 18.0, 4.0, (string) ($row['quantity'] ?? ''), 7, 'C');
            $this->writeAt(152.5, $y, 18.0, 4.0, $this->money($row['rate'] ?? ''), 7, 'C');
            $this->writeAt(173.0, $y, 27.0, 4.0, $this->money($row['amount'] ?? ''), 7, 'C');
        }
    }

    private function drawTotals(array $customer, array $totals): void
    {
        $grand = (float) $totals['grand'];
        if ($this->billType === 'cash') {
            $this->writeAt(106.5, 265.0, 18.0, 5.0, $this->money($grand), 9, 'C', [25, 25, 25], 'B');
            return;
        }

        $gst = (float) $totals['gst'];
        $base = (float) $totals['subtotal'];
        $customerGstin = preg_replace('/\s+/', '', (string) ($customer['gst_number'] ?? ''));
        $stateCode = substr($customerGstin, 0, 2);

        // Supplier GSTIN printed on the provided design begins with 29 (Karnataka).
        // If the customer's GSTIN is Karnataka, split the already-saved GST equally;
        // otherwise show it as IGST. No tax rate or historical tax amount is recalculated.
        $sgst = 0.0;
        $cgst = 0.0;
        $igst = 0.0;
        if ($gst > 0) {
            if ($stateCode === '29' || $stateCode === '') {
                $sgst = round($gst / 2, 2);
                $cgst = round($gst - $sgst, 2);
            } else {
                $igst = $gst;
            }
        }

        $this->writeAt(139.5, 218.0, 14.0, 4.0, $this->money($base), 7.5, 'R');
        $this->writeAt(174.0, 227.5, 25.0, 4.0, $this->money($sgst), 7.5, 'R');
        $this->writeAt(174.0, 235.0, 25.0, 4.0, $this->money($cgst), 7.5, 'R');
        $this->writeAt(174.0, 242.5, 25.0, 4.0, $this->money($igst), 7.5, 'R');
        $this->writeAt(174.0, 250.0, 25.0, 4.0, '0.00', 7.5, 'R');
        $this->writeAt(129.0, 260.0, 70.0, 5.0, $this->money($grand), 10, 'R', [220, 45, 35], 'B');
        $this->writeAt(18.0, 236.0, 110.0, 4.0, $this->amountInWords($grand), 7, '');
        $this->writeAt(170.0, 274.0, 28.0, 4.0, $this->money((float) $totals['paid']), 6.5, 'R');
        $this->writeAt(170.0, 279.0, 28.0, 4.0, $this->money((float) $totals['pending']), 6.5, 'R');
    }

    private function writeAt(float $x, float $y, float $w, float $h, string $value, int $size = 8, string $align = '', array $color = [35, 35, 35], string $style = ''): void
    {
        if ($value === '') {
            return;
        }
        $this->SetXY($x, $y);
        $this->SetFont('Arial', $style, $size);
        $this->SetTextColor($color[0], $color[1], $color[2]);
        $this->Cell($w, $h, $this->safe($value), 0, 0, $align);
    }

    private function safe(string $value): string
    {
        $value = str_replace(["\r", "\n", "\t"], ' ', $value);
        $converted = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);
        return $converted === false ? $value : $converted;
    }

    private function cleanText(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value));
    }

    private function money($value): string
    {
        if ($value === '' || $value === null) {
            return '';
        }
        return number_format((float) $value, 2, '.', ',');
    }

    private function billNumber(int $customerId): string
    {
        return ($this->billType === 'gst' ? 'GST-' : 'CB-') . date('ymd') . '-C' . str_pad((string) $customerId, 4, '0', STR_PAD_LEFT);
    }

    private function amountInWords(float $amount): string
    {
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);
        return 'Rupees ' . $this->numberWords($rupees) .
            ($paise > 0 ? ' and ' . $this->numberWords($paise) . ' paise' : '') . ' only';
    }

    private function numberWords(int $number): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        if ($number < 20)
            return $ones[$number];
        if ($number < 100)
            return $tens[intdiv($number, 10)] . ($number % 10 ? ' ' . $ones[$number % 10] : '');
        if ($number < 1000)
            return $ones[intdiv($number, 100)] . ' Hundred' . ($number % 100 ? ' ' . $this->numberWords($number % 100) : '');
        foreach ([10000000 => 'Crore', 100000 => 'Lakh', 1000 => 'Thousand'] as $unit => $label) {
            if ($number >= $unit)
                return $this->numberWords(intdiv($number, $unit)) . ' ' . $label . ($number % $unit ? ' ' . $this->numberWords($number % $unit) : '');
        }
        return (string) $number;
    }
}
