<?php

require_once __DIR__ . '/fpdf/fpdf.php';

class PaymentReportPDF extends FPDF
{
    private array $currentColumns = [];
    private bool $alternateRow = false;

    public string $reportTitle = 'Payment Report';

    public function Header()
    {
        $banner = dirname(__DIR__) .
            '/assets/images/shri-durga-banner.png';

        if (file_exists($banner)) {
            $this->Image($banner, 10, 8, 277);
        }

        $this->SetY(76);

        $this->SetDrawColor(220, 220, 220);
        $this->Line(10, 76, 287, 76);

        $this->SetY(81);

        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(45, 35, 85);

        $this->Cell(
            0,
            10,
            $this->safeText($this->reportTitle),
            0,
            1,
            'C'
        );

        $this->Ln(3);

        $this->SetTextColor(35, 35, 35);
    }

    public function Footer()
    {
        $this->SetY(-15);

        $this->SetDrawColor(220, 220, 220);
        $this->Line(10, $this->GetY(), 287, $this->GetY());

        $this->Ln(2);

        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(110, 110, 110);

        $this->Cell(
            0,
            7,
            'Sri Durga Printers | Page ' .
            $this->PageNo() . ' of {nb}',
            0,
            0,
            'C'
        );
    }

    public function reportHeading(
        string $label,
        string $value
    ): void {
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(75, 55, 140);

        $this->Cell(
            35,
            7,
            $this->safeText($label),
            0,
            0
        );

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(40, 40, 40);

        $this->Cell(
            0,
            7,
            $this->safeText($value),
            0,
            1
        );
    }

    public function tableHeader(array $columns): void
    {
        $this->currentColumns = $columns;

        $this->SetFillColor(75, 55, 140);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(75, 55, 140);

        $this->SetFont('Arial', 'B', 8);

        foreach ($columns as $column) {
            $this->Cell(
                $column['width'],
                10,
                $this->safeText($column['label']),
                1,
                0,
                'C',
                true
            );
        }

        $this->Ln();

        $this->SetTextColor(35, 35, 35);
        $this->SetDrawColor(220, 220, 220);
        $this->SetFont('Arial', '', 8);

        $this->alternateRow = false;
    }

    public function tableRow(
        array $values,
        array $widths
    ): void {
        if ($this->GetY() > 185) {
            $this->AddPage();
            $this->tableHeader($this->currentColumns);
        }

        $this->alternateRow = !$this->alternateRow;

        if ($this->alternateRow) {
            $this->SetFillColor(247, 245, 252);
        } else {
            $this->SetFillColor(255, 255, 255);
        }

        $this->SetFont('Arial', '', 8);
        $this->SetDrawColor(225, 225, 225);

        foreach ($values as $index => $value) {
            $this->Cell(
                $widths[$index],
                9,
                $this->safeText((string) $value),
                1,
                0,
                'C',
                true
            );
        }

        $this->Ln();
    }

    public function totalRow(float $total): void
    {
        $this->Ln(5);

        $totalWidth = 277;
        $amountWidth = 65;

        if (!empty($this->currentColumns)) {
            $totalWidth = array_sum(
                array_column($this->currentColumns, 'width')
            );

            $amountWidth = end($this->currentColumns)['width'];
        }

        $labelWidth = $totalWidth - $amountWidth;

        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(239, 234, 255);
        $this->SetDrawColor(190, 175, 225);
        $this->SetTextColor(65, 45, 125);

        $this->Cell(
            $labelWidth,
            11,
            'TOTAL AMOUNT RECEIVED',
            1,
            0,
            'R',
            true
        );

        $this->SetTextColor(20, 110, 65);

        $this->Cell(
            $amountWidth,
            11,
            'Rs. ' . number_format($total, 2),
            1,
            1,
            'R',
            true
        );

        $this->SetTextColor(35, 35, 35);
    }

    public function safeText(string $value): string
    {
        $converted = iconv(
            'UTF-8',
            'windows-1252//TRANSLIT',
            $value
        );

        return $converted !== false ? $converted : $value;
    }
}
