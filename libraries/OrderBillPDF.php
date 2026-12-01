<?php

require_once __DIR__ . '/fpdf/fpdf.php';

/**
 * Uses the exact GST and Cash Bill artwork supplied for Sri Durga Printers.
 * The order's saved GST type and saved tax amounts are used; no GST is
 * recalculated during bill generation.
 *
 * Coordinates below were measured from the template JPGs:
 *   GST  template 1454x2048 px -> 210 x 295.7 mm (0.1444 mm/px)
 *   Cash template 1311x2048 px -> 190 x 296.5 mm (0.1449 mm/px)
 * All text is positioned by its vertical CENTRE ($cy) so it sits in the
 * middle of its row/line regardless of font size.
 */
class OrderBillPDF extends FPDF
{
    private string $billType;
    private string $templatePath;
    private float $pageW;
    private float $pageH;
    private int $rowsPerPage;
    private int $rowIndex = 0;
    private array $order = [];

    /** Global fine-tuning in mm [dx, dy] per bill type. Change only if needed. */
    private array $nudge = [
        'gst' => [0.0, 0.0],
        'cash' => [0.0, 0.0],
    ];

    /** Show GST % next to SGST/CGST/IGST (display only, derived from saved amounts). */
    private bool $showGstRate = true;

    public function __construct(string $billType)
    {
        $this->billType = $billType === 'gst' ? 'gst' : 'cash';
        $root = dirname(__DIR__);
        $this->templatePath = $root . '/assets/images/bills/' .
            ($this->billType === 'gst'
                ? 'gst-bill-template.jpg'
                : 'cash-bill-template.jpg');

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
            // The template has 17 item rows; the 18th row is the TOTAL row.
            $this->rowsPerPage = 17;
        }

        parent::__construct('P', 'mm', [$this->pageW, $this->pageH]);
        $this->SetMargins(0, 0, 0);
        $this->SetAutoPageBreak(false);
        $this->cMargin = 0; // exact cell positioning (no hidden 1mm inner padding)
        $this->SetTitle('Sri Durga Printers Invoice');
        $this->SetAuthor('Sri Durga Digital Prints');
    }

    public function generateBill(array $order, array $rows, array $totals): void
    {
        $this->order = $order;
        $this->AddBillPage(false);

        foreach ($rows as $row) {
            if ($this->rowIndex >= $this->rowsPerPage) {
                $this->AddBillPage(true);
            }
            $this->drawItemRow($row, $this->rowIndex);
            $this->rowIndex++;
        }

        $this->drawTotals($totals);
    }

    // ------------------------------------------------------------------
    // PAGE HEADER (customer block)
    // ------------------------------------------------------------------

    private function AddBillPage(bool $continuation): void
    {
        $this->AddPage();
        $this->Image($this->templatePath, 0, 0, $this->pageW, $this->pageH);
        $this->rowIndex = 0;
        $this->SetTextColor(35, 35, 35);

        $customerName = $this->cleanText(
            (string) (($this->order['company_name'] ?? '') ?: ($this->order['customer_name'] ?? ''))
        );
        $address = $this->cleanText(
            (string) ($this->order['address'] ?? '') .
            (!empty($this->order['city']) ? ', ' . $this->order['city'] : '')
        );
        $invoiceNumber = (string) ($this->order['invoice_number'] ?? '');
        $invoiceDate = !empty($this->order['invoice_date'])
            ? date('d-m-Y', strtotime($this->order['invoice_date']))
            : date('d-m-Y');

        if ($this->billType === 'cash') {
            //          x      cy    w      text            size align style
            $this->put(23.5, 76.3, 102.0, $customerName, 11, 'L', 'B');
            $this->put(16.5, 87.8, 109.0, $address, 9.5, 'L');
            $this->put(140.5, 76.5, 35.0, $invoiceNumber, 10, 'L', 'B');
            $this->put(142.0, 88.6, 30.4, $invoiceDate, 11, 'C', 'B');
            if ($continuation) {
                $this->put(142.0, 82.5, 30.0, 'Continued', 8, 'L');
            }
            return;
        }

        // ---------------- GST bill ----------------
        $this->put(19.5, 48.7, 125.0, $customerName, 11, 'L', 'B');
        $this->put(11.5, 56.5, 134.0, $address, 9, 'L');

        // PIN line (template: between "PIN" and "Mobile :")
        $pin = (string) ($this->order['pincode'] ?? $this->order['pin_code'] ?? $this->order['pin'] ?? '');
        $this->put(52.0, 61.4, 31.0, $pin, 9, 'C');

        // Mobile line (after "Mobile :")
        $this->put(101.5, 61.4, 44.0, (string) ($this->order['mobile_number'] ?? ''), 9, 'L');

        // GSTIN: one character per printed box (15 boxes)
        $gstin = strtoupper(preg_replace('/\s+/', '', (string) ($this->order['gst_number'] ?? '')));
        $cellStart = 20.94;
        $cellPitch = 8.478;
        for ($i = 0; $i < 15 && $i < strlen($gstin); $i++) {
            $this->put($cellStart + $i * $cellPitch, 68.3, $cellPitch, $gstin[$i], 11, 'C', 'B', [35, 35, 35], false);
        }

        // Cover the sample bill number in the supplied artwork.
        $this->SetFillColor(255, 255, 255);
        $this->Rect(165.0, 42.8, 36.5, 7.0, 'F');
        $this->put(165.5, 46.3, 36.0, $invoiceNumber, 10, 'L', 'B', [210, 45, 35]);

        $this->put(163.0, 59.3, 36.0, $invoiceDate, 11, 'L');

        if ($continuation) {
            $this->put(153.0, 67.0, 40.0, 'Continued', 8, 'L');
        }
    }

    // ------------------------------------------------------------------
    // ITEM ROWS
    // ------------------------------------------------------------------

    private function drawItemRow(array $row, int $index): void
    {
        $desc = $this->cleanText((string) ($row['description'] ?? ''));
        $qty = (string) ($row['quantity'] ?? '');

        if ($this->billType === 'cash') {
            // Rows are 8.977mm apart; first row centre = 106.56mm
            $cy = 106.56 + ($index * 8.977);
            $this->put(15.8, $cy, 16.8, (string) ($index + 1), 10, 'C');
            $this->put(33.8, $cy, 66.4, $desc, 10, 'L');
            $this->put(101.5, $cy, 18.9, $qty, 10, 'C');
            $this->put(121.0, $cy, 18.7, $this->money($row['rate'] ?? ''), 10, 'R');
            $this->putCashAmount($cy, $row['amount'] ?? '', 10);
            return;
        }

        // GST: first row centre = 85.0mm, pitch 9.0mm
        $cy = 85.0 + ($index * 9.0);
        $this->put(8.1, $cy, 10.8, (string) ($index + 1), 10, 'C');
        $this->put(20.5, $cy, 93.5, $desc, 10, 'L');
        // HSN column (115.1 - 131.9mm) intentionally blank: not in schema.
        $this->put(132.4, $cy, 19.5, $qty, 10, 'C');
        $this->put(153.0, $cy, 18.0, $this->money($row['rate'] ?? ''), 10, 'R');
        $this->put(174.0, $cy, 26.0, $this->money($row['amount'] ?? ''), 10, 'R');
    }

    // ------------------------------------------------------------------
    // TOTALS
    // ------------------------------------------------------------------

    private function drawTotals(array $totals): void
    {
        $grand = (float) $totals['grand'];

        if ($this->billType === 'cash') {
            $this->putCashAmount(259.1, $grand, 12, 'B', [25, 25, 25]);
            return;
        }

        $base = (float) $totals['subtotal'];
        $gst = (float) $totals['gst'];
        $gstType = (string) ($totals['gst_type'] ?? 'none');

        $sgst = 0.0;
        $cgst = 0.0;
        $igst = 0.0;

        if ($gstType === 'intra') {
            $sgst = round($gst / 2, 2);
            $cgst = round($gst - $sgst, 2);
        } elseif ($gstType === 'inter') {
            $igst = $gst;
        }

        // Amount column: x 174 - 200mm, right aligned
        $this->put(174.0, 217.9, 26.0, $this->money($base), 10.5, 'R', 'B');
        $this->put(174.0, 225.0, 26.0, $this->money($sgst), 10.5, 'R');
        $this->put(174.0, 232.4, 26.0, $this->money($cgst), 10.5, 'R');
        $this->put(174.0, 239.8, 26.0, $this->money($igst), 10.5, 'R');
        $this->put(174.0, 247.6, 26.0, '0.00', 10.5, 'R');
        $this->put(174.0, 255.9, 26.0, $this->money($grand), 12, 'R', 'B', [220, 45, 35]);

        // GST % in front of the printed "%" sign (display only)
        if ($this->showGstRate) {
            if ($gstType === 'intra') {
                $half = $this->rateLabel($base, $gst, 2);
                $this->put(150.5, 225.0, 10.0, $half, 9, 'R');
                $this->put(150.5, 232.4, 10.0, $half, 9, 'R');
            } elseif ($gstType === 'inter') {
                $this->put(150.5, 239.8, 10.0, $this->rateLabel($base, $gst, 1), 9, 'R');
            }
        }

        // Rupees in words: wraps over the three printed lines
        $lines = $this->wrapWords($this->amountInWords($grand), [82.0, 112.0, 112.0], 10);
        $xs = [42.5, 11.8, 11.8];
        $cys = [241.2, 248.7, 256.8];
        $ws = [82.0, 112.0, 112.0];
        foreach ($lines as $i => $line) {
            $this->put($xs[$i], $cys[$i], $ws[$i], $line, 10, 'L');
        }
    }

    // ------------------------------------------------------------------
    // DRAWING HELPERS
    // ------------------------------------------------------------------

    /**
     * Writes text vertically centred on $cy. Shrinks the font (down to 6pt)
     * when the text would not fit in $w, so long names never spill over lines.
     */
    private function put(
        float $x,
        float $cy,
        float $w,
        string $value,
        float $size = 10.0,
        string $align = 'L',
        string $style = '',
        array $color = [35, 35, 35],
        bool $fit = true
    ): void {
        if ($value === '') {
            return;
        }

        $h = 6.0;
        $text = $this->safe($value);

        if ($fit) {
            $size = $this->fitSize($text, $w, $size, $style);
        }

        [$dx, $dy] = $this->nudge[$this->billType];

        $this->SetXY($x + $dx, $cy - $h / 2 + $dy);
        $this->SetFont('Arial', $style, $size);
        $this->SetTextColor($color[0], $color[1], $color[2]);
        $this->Cell($w, $h, $text, 0, 0, $align);
    }

    private function fitSize(string $text, float $w, float $size, string $style, float $min = 6.0): float
    {
        $this->SetFont('Arial', $style, $size);
        while ($size > $min && $this->GetStringWidth($text) > $w) {
            $size -= 0.25;
            $this->SetFont('Arial', $style, $size);
        }
        return $size;
    }

    /** Cash bill amount cell: rupees right-aligned, paise in the narrow column. */
    private function putCashAmount(
        float $cy,
        $value,
        float $size,
        string $style = '',
        array $color = [35, 35, 35]
    ): void {
        $money = $this->money($value);
        if ($money === '') {
            return;
        }
        [$rupees, $paise] = explode('.', $money);
        $this->put(141.5, $cy, 22.5, $rupees, $size, 'R', $style, $color);
        $this->put(165.0, $cy, 10.9, $paise, $size, 'C', $style, $color);
    }

    /** Splits text into the given line widths (mm) using the current font size. */
    private function wrapWords(string $text, array $widths, float $size): array
    {
        $this->SetFont('Arial', '', $size);
        $lines = [''];
        $idx = 0;

        foreach (explode(' ', $text) as $word) {
            $candidate = $lines[$idx] === '' ? $word : $lines[$idx] . ' ' . $word;
            if (
                $this->GetStringWidth($candidate) > $widths[$idx]
                && $lines[$idx] !== ''
                && $idx < count($widths) - 1
            ) {
                $idx++;
                $lines[$idx] = $word;
            } else {
                $lines[$idx] = $candidate;
            }
        }

        return $lines;
    }

    private function rateLabel(float $base, float $gst, float $divisor): string
    {
        if ($base <= 0 || $gst <= 0) {
            return '';
        }
        $rate = ($gst / $base * 100) / $divisor;
        return rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
    }

    private function safe(string $value): string
    {
        $value = str_replace(["\r", "\n", "\t"], ' ', $value);
        $converted = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $value);
        return $converted === false ? $value : $converted;
    }

    // Do not name this Text/text: FPDF already exposes a public Text() method.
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
            if ($number >= $unit) {
                return $this->numberWords(intdiv($number, $unit)) . ' ' . $label .
                    ($number % $unit ? ' ' . $this->numberWords($number % $unit) : '');
            }
        }

        return (string) $number;
    }
}