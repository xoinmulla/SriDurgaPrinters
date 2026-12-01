<?php

class ReportController extends Controller
{
    private ReportOps $reportOps;

    public function __construct()
    {
        $database = new Database();

        $this->reportOps = new ReportOps(
            $database->connect()
        );
    }

    public function index()
    {
        $customers = $this->reportOps->getCustomers();
        $pageSize = 10;
        $pageNumbers = [];
        foreach (['customer_page', 'daily_page', 'mode_page', 'printing_page'] as $pageKey) {
            $pageNumbers[$pageKey] = max(1, (int) ($_GET[$pageKey] ?? 1));
        }

        // Customer-wise report filters
        $customerId = filter_var(
            $_GET['customer_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');

        $customerPayments = [];
        $customerTotal = 0;
        $customerStats = ['total_rows' => 0, 'total_amount' => 0];
        $customerReportError = '';

        if (
            $dateFrom !== '' &&
            !$this->isValidDate($dateFrom)
        ) {
            $customerReportError = 'Invalid start date.';
        } elseif (
            $dateTo !== '' &&
            !$this->isValidDate($dateTo)
        ) {
            $customerReportError = 'Invalid end date.';
        } elseif (
            $dateFrom !== '' &&
            $dateTo !== '' &&
            $dateFrom > $dateTo
        ) {
            $customerReportError =
                'Start date cannot be after end date.';
        } elseif ($customerId !== false && $customerId > 0) {
            $customerPayments = $this->reportOps
                ->getCustomerPayments(
                    (int) $customerId,
                    $dateFrom,
                    $dateTo,
                    $pageSize,
                    ($pageNumbers['customer_page'] - 1) * $pageSize
                );
            $customerStats = $this->reportOps->getCustomerPaymentsStats((int) $customerId, $dateFrom, $dateTo);
            $customerTotal = (float) $customerStats['total_amount'];
        }

        // Daily report filter
        $dailyDate = trim(
            $_GET['daily_date'] ?? date('Y-m-d')
        );

        $dailyPayments = [];
        $dailyTotal = 0;
        $dailyStats = ['total_rows' => 0, 'total_amount' => 0];
        $dailyReportError = '';

        if (!$this->isValidDate($dailyDate)) {
            $dailyReportError = 'Please select a valid date.';
        } else {
            $dailyPayments = $this->reportOps->getDailyPayments(
                $dailyDate,
                $pageSize,
                ($pageNumbers['daily_page'] - 1) * $pageSize
            );
            $dailyStats = $this->reportOps->getDailyPaymentsStats($dailyDate);
            $dailyTotal = (float) $dailyStats['total_amount'];
        }


        // Payment mode report filters
        $paymentMode = trim($_GET['payment_mode'] ?? '');
        $modeDateFrom = trim($_GET['mode_date_from'] ?? '');
        $modeDateTo = trim($_GET['mode_date_to'] ?? '');

        $allowedPaymentModes = ['Cash', 'UPI', 'Bank Transfer', 'Card'];
        $paymentModeReportError = '';
        $modePayments = [];
        $modeSummary = [];
        $modeTotal = 0.0;
        $modeStats = ['total_rows' => 0, 'total_amount' => 0];

        if ($paymentMode !== '' && !in_array($paymentMode, $allowedPaymentModes, true)) {
            $paymentModeReportError = 'Please select a valid payment mode.';
        } elseif (
            $modeDateFrom !== '' &&
            !$this->isValidDate($modeDateFrom)
        ) {
            $paymentModeReportError = 'Invalid payment mode report start date.';
        } elseif (
            $modeDateTo !== '' &&
            !$this->isValidDate($modeDateTo)
        ) {
            $paymentModeReportError = 'Invalid payment mode report end date.';
        } elseif (
            $modeDateFrom !== '' &&
            $modeDateTo !== '' &&
            $modeDateFrom > $modeDateTo
        ) {
            $paymentModeReportError = 'Payment mode report start date cannot be after end date.';
        } else {
            $modeSummary = $this->reportOps->getPaymentModeSummary(
                $modeDateFrom,
                $modeDateTo
            );

            $modePayments = $this->reportOps->getPaymentModePayments(
                $paymentMode,
                $modeDateFrom,
                $modeDateTo,
                $pageSize,
                ($pageNumbers['mode_page'] - 1) * $pageSize
            );
            $modeStats = $this->reportOps->getPaymentModePaymentsStats($paymentMode, $modeDateFrom, $modeDateTo);
            $modeTotal = (float) $modeStats['total_amount'];
        }

        // Printing report: date-wise production tracking (independent of payment reports).
        $printingDate = trim($_GET['printing_date'] ?? date('Y-m-d'));
        $printingSearch = trim($_GET['printing_search'] ?? '');
        $printingSearch = substr($printingSearch, 0, 100);
        $printingRows = [];
        $printingTotals = [
            'quantity' => 0,
            'front' => 0,
            'front_back' => 0
        ];
        $printingReportError = '';
        $printingStats = ['total_rows' => 0, 'total_quantity' => 0, 'total_front' => 0, 'total_front_back' => 0];

        if ($this->isValidDate($printingDate)) {
            $printingRows = $this->reportOps->getPrintingReport(
                $printingDate,
                $pageSize,
                ($pageNumbers['printing_page'] - 1) * $pageSize,
                $printingSearch
            );
            $printingStats = $this->reportOps->getPrintingReportStats(
                $printingDate,
                $printingSearch
            );
            $printingTotals = [
                'quantity' => (int) $printingStats['total_quantity'],
                'front' => (int) $printingStats['total_front'],
                'front_back' => (int) $printingStats['total_front_back']
            ];
        } else {
            $printingReportError = 'Please select a valid printing date.';
        }

        $printingSaved = ($_GET['printing_saved'] ?? '') === '1';

        $this->view('reports/index', [
            'pageTitle' => 'Payment Reports',
            'currentPage' => 'reports',

            'customers' => $customers,

            'customerId' => $customerId ?: '',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'customerPayments' => $customerPayments,
            'customerTotal' => $customerTotal,
            'customerReportError' => $customerReportError,
            'customerStats' => $customerStats,
            'customerPage' => $pageNumbers['customer_page'],

            'dailyDate' => $dailyDate,
            'dailyPayments' => $dailyPayments,
            'dailyTotal' => $dailyTotal,
            'dailyReportError' => $dailyReportError,
            'dailyStats' => $dailyStats,
            'dailyPage' => $pageNumbers['daily_page'],

            'paymentMode' => $paymentMode,
            'modeDateFrom' => $modeDateFrom,
            'modeDateTo' => $modeDateTo,
            'allowedPaymentModes' => $allowedPaymentModes,
            'modePayments' => $modePayments,
            'modeSummary' => $modeSummary,
            'modeTotal' => $modeTotal,
            'paymentModeReportError' => $paymentModeReportError,
            'modeStats' => $modeStats,
            'modePage' => $pageNumbers['mode_page'],

            'printingDate' => $printingDate,
            'printingSearch' => $printingSearch,
            'printingRows' => $printingRows,
            'printingTotals' => $printingTotals,
            'printingReportError' => $printingReportError,
            'printingSaved' => $printingSaved,
            'printingStats' => $printingStats,
            'printingPage' => $pageNumbers['printing_page'],
            'reportPageSize' => $pageSize
        ]);
    }

    /**
     * Save the printed quantity for each order item on the selected date.
     * This endpoint is isolated from order creation and payment calculations.
     */
    public function savePrintingProgress(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method not allowed.');
        }

        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $postedToken = $_POST['csrf_token'] ?? '';
        if (
            !is_string($sessionToken) || $sessionToken === '' ||
            !is_string($postedToken) || !hash_equals($sessionToken, $postedToken)
        ) {
            http_response_code(403);
            exit('Invalid security token. Refresh the page and try again.');
        }

        $printingDate = trim($_POST['printing_date'] ?? '');
        $printingSearch = substr(trim($_POST['printing_search'] ?? ''), 0, 100);
        if (!$this->isValidDate($printingDate)) {
            http_response_code(400);
            exit('Please select a valid printing date.');
        }

        $printedValues = $_POST['printed'] ?? [];
        if (!is_array($printedValues)) {
            http_response_code(400);
            exit('Invalid printing quantities.');
        }

        try {
            $this->reportOps->savePrintingProgress($printingDate, $printedValues);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            exit(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }

        header('Location: ' . BASE_URL . '/reports?active_tab=printing&printing_date=' .
            rawurlencode($printingDate) .
            '&printing_search=' . rawurlencode($printingSearch) .
            '&printing_page=' . max(1, (int) ($_POST['printing_page'] ?? 1)) .
            '&printing_saved=1');
        exit;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed !== false &&
            $parsed->format('Y-m-d') === $date;
    }


    // ==========================================
// CUSTOMER-WISE PAYMENT PDF
// ==========================================

    public function customerPdf(): void
    {
        $customerId = filter_var(
            $_GET['customer_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $dateFrom = trim($_GET['date_from'] ?? '');
        $dateTo = trim($_GET['date_to'] ?? '');

        if (!$customerId || $customerId <= 0) {
            http_response_code(400);
            exit('Please select a valid customer.');
        }

        if (
            ($dateFrom !== '' && !$this->isValidDate($dateFrom)) ||
            ($dateTo !== '' && !$this->isValidDate($dateTo)) ||
            ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo)
        ) {
            http_response_code(400);
            exit('Invalid report date range.');
        }

        $customers = $this->reportOps->getCustomers();
        $pageSize = 10;
        $pageNumbers = [];
        foreach (['customer_page', 'daily_page', 'mode_page', 'printing_page'] as $pageKey) {
            $pageNumbers[$pageKey] = max(1, (int) ($_GET[$pageKey] ?? 1));
        }
        $selectedCustomer = null;

        foreach ($customers as $customer) {
            if ((int) $customer['id'] === $customerId) {
                $selectedCustomer = $customer;
                break;
            }
        }

        if (!$selectedCustomer) {
            http_response_code(404);
            exit('Customer not found.');
        }

        $payments = $this->reportOps->getCustomerPayments(
            $customerId,
            $dateFrom,
            $dateTo
        );

        $total = 0;

        foreach ($payments as $payment) {
            $total += (float) $payment['amount_paid'];
        }

        require_once dirname(__DIR__) .
            '/libraries/PaymentReportPDF.php';

        $pdf = new PaymentReportPDF('L', 'mm', 'A4');
        $pdf->AliasNbPages();
        $pdf->reportTitle = 'Customer-wise Payment Report';
        $pdf->AddPage();

        $pdf->reportHeading(
            'Customer:',
            $selectedCustomer['customer_name']
        );

        $pdf->reportHeading(
            'Mobile:',
            $selectedCustomer['mobile_number'] ?? '-'
        );

        $pdf->reportHeading(
            'Date Range:',
            ($dateFrom ?: 'All dates') . ' to ' .
            ($dateTo ?: 'All dates')
        );

        $pdf->reportHeading(
            'Generated:',
            date('d M Y, h:i A')
        );

        $pdf->Ln(5);

        $columns = [
            ['label' => '#', 'width' => 10],
            ['label' => 'Company Name', 'width' => 60],
            ['label' => 'Order ID', 'width' => 45],
            ['label' => 'Payment Date', 'width' => 38],
            ['label' => 'Payment Mode', 'width' => 42],
            ['label' => 'Amount Received (Rs.)', 'width' => 82]
        ];

        $widths = array_column($columns, 'width');

        $pdf->tableHeader($columns);

        foreach ($payments as $index => $payment) {
            $pdf->tableRow([
                $index + 1,
                $payment['company_name'] ?: '-',
                $payment['order_number'],
                date('d M Y', strtotime($payment['payment_date'])),
                $payment['payment_mode'],
                number_format((float) $payment['amount_paid'], 2)
            ], $widths);
        }

        $pdf->totalRow($total);

        $filename = 'Customer_Payment_Report_' .
            $customerId . '_' . date('Ymd_His') . '.pdf';

        $pdf->Output('D', $filename);
        exit;
    }


    // ==========================================
// DAILY PAYMENT PDF
// ==========================================

    public function dailyPdf(): void
    {
        $dailyDate = trim($_GET['daily_date'] ?? '');

        if (!$this->isValidDate($dailyDate)) {
            http_response_code(400);
            exit('Please select a valid payment date.');
        }

        $payments = $this->reportOps->getDailyPayments($dailyDate);

        $total = 0;

        foreach ($payments as $payment) {
            $total += (float) $payment['amount_paid'];
        }

        require_once dirname(__DIR__) .
            '/libraries/PaymentReportPDF.php';

        $pdf = new PaymentReportPDF('L', 'mm', 'A4');
        $pdf->AliasNbPages();
        $pdf->reportTitle = 'Daily Payment Report';
        $pdf->AddPage();

        $pdf->reportHeading(
            'Payment Date:',
            date('d M Y', strtotime($dailyDate))
        );

        $pdf->reportHeading(
            'Generated:',
            date('d M Y, h:i A')
        );

        $pdf->Ln(5);

        $columns = [
            ['label' => '#', 'width' => 10],
            ['label' => 'Company Name', 'width' => 52],
            ['label' => 'Order ID', 'width' => 42],
            ['label' => 'Customer', 'width' => 48],
            ['label' => 'Mobile', 'width' => 35],
            ['label' => 'Payment Mode', 'width' => 38],
            ['label' => 'Amount (Rs.)', 'width' => 52]
        ];

        $widths = array_column($columns, 'width');

        $pdf->tableHeader($columns);

        foreach ($payments as $index => $payment) {
            $pdf->tableRow([
                $index + 1,
                $payment['company_name'] ?: '-',
                $payment['order_number'],
                $payment['customer_name'],
                $payment['mobile_number'],
                $payment['payment_mode'],
                number_format((float) $payment['amount_paid'], 2)
            ], $widths);
        }

        $pdf->totalRow($total);

        $filename = 'Daily_Payment_Report_' .
            date('Ymd', strtotime($dailyDate)) . '.pdf';

        $pdf->Output('D', $filename);
        exit;
    }
}