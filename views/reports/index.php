<?php
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-heading">
    <div>
        <h1>Payment Reports</h1>
        <p>View customer-wise and daily payment collections</p>
    </div>
</div>

<?php
$activeReportTab = $_GET['active_tab'] ?? 'customer';
$validReportTabs = ['customer', 'daily', 'mode', 'printing'];
if (!in_array($activeReportTab, $validReportTabs, true)) {
    $activeReportTab = 'customer';
}
?>
<?php
$reportPagination = static function (string $tab, int $currentPage, int $totalRows, array $filters = []): void {
    $perPage = 10;
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($totalPages <= 1) {
        echo '<div class="small text-secondary mt-3">Showing ' . $totalRows . ' records</div>';
        return;
    }
    $currentPage = min(max(1, $currentPage), $totalPages);
    $start = (($currentPage - 1) * $perPage) + 1;
    $end = min($currentPage * $perPage, $totalRows);
    $pageKey = $tab . '_page';
    echo '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">';
    echo '<small class="text-secondary">Showing ' . $start . '–' . $end . ' of ' . $totalRows . ' records</small>';
    echo '<nav aria-label="' . htmlspecialchars($tab) . ' report pagination"><ul class="pagination pagination-sm mb-0">';
    for ($p = 1; $p <= $totalPages; $p++) {
        $query = array_merge($_GET, $filters, ['active_tab' => $tab, $pageKey => $p]);
        $url = BASE_URL . '/reports?' . htmlspecialchars(http_build_query($query), ENT_QUOTES, 'UTF-8');
        $active = $p === $currentPage ? ' active' : '';
        echo '<li class="page-item' . $active . '"><a class="page-link" href="' . $url . '">' . $p . '</a></li>';
    }
    echo '</ul></nav></div>';
};
?>


<style>
    .report-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        padding: 8px;
        margin-bottom: 20px;
        background: #ffffff;
        border: 1px solid #e9e6f2;
        border-radius: 14px;
    }

    .report-tab-button {
        flex: 1 1 180px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 46px;
        padding: 11px 16px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: #55516b;
        font-weight: 600;
        transition: background .2s ease, color .2s ease, box-shadow .2s ease;
    }

    .report-tab-button:hover {
        background: #f4f0ff;
        color: #7048d8;
    }

    .report-tab-button.active {
        color: #fff;
        background: #7048d8;
        box-shadow: 0 4px 12px rgba(112, 72, 216, .18);
    }

    .report-tab-panel[hidden] {
        display: none !important;
    }

    @media (max-width: 576px) {
        .report-tab-button {
            flex-basis: 100%;
        }
    }
</style>

<div class="report-tabs" role="tablist" aria-label="Payment report types">
    <button type="button" class="report-tab-button" id="tab-customer" role="tab" aria-controls="panel-customer"
        data-report-tab="customer">
        <i class="fa-solid fa-users"></i> Customer-wise
    </button>
    <button type="button" class="report-tab-button" id="tab-daily" role="tab" aria-controls="panel-daily"
        data-report-tab="daily">
        <i class="fa-solid fa-calendar-day"></i> Daily Report
    </button>
    <button type="button" class="report-tab-button" id="tab-mode" role="tab" aria-controls="panel-mode"
        data-report-tab="mode">
        <i class="fa-solid fa-wallet"></i> Payment Mode
    </button>
    <button type="button" class="report-tab-button" id="tab-printing" role="tab" aria-controls="panel-printing"
        data-report-tab="printing">
        <i class="fa-solid fa-print"></i> Printing Report
    </button>
</div>

<!-- CUSTOMER-WISE PAYMENT REPORT -->
<section class="report-tab-panel" id="panel-customer" role="tabpanel" aria-labelledby="tab-customer">
    <div class="custom-card mb-4">

        <h5 class="card-title mb-4">
            <i class="fa-solid fa-users me-2"></i>
            Customer-wise Payment Report
        </h5>

        <form method="GET" action="<?= BASE_URL ?>/reports" class="row g-3 mb-4">
            <input type="hidden" name="active_tab" value="customer">

            <div class="col-md-4">
                <label class="form-label">Select Customer</label>

                <select name="customer_id" class="form-control-custom" required>
                    <option value="">Choose Customer</option>

                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= (int) $customer['id'] ?>" <?= (string) $customerId === (string) $customer['id']
                               ? 'selected'
                               : '' ?>>

                            <?= htmlspecialchars($customer['customer_name']) ?>
                            <?php if (!empty($customer['company_name'])): ?>
                                - <?= htmlspecialchars($customer['company_name']) ?>
                            <?php endif; ?>

                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">From Date</label>
                <input type="date" name="date_from" class="form-control-custom"
                    value="<?= htmlspecialchars($dateFrom) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">To Date</label>
                <input type="date" name="date_to" class="form-control-custom" value="<?= htmlspecialchars($dateTo) ?>">
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn-primary-custom w-100">
                    <i class="fa-solid fa-search me-1"></i>
                    Generate
                </button>
            </div>

            <input type="hidden" name="daily_date" value="<?= htmlspecialchars($dailyDate) ?>">
        </form>

        <?php if ($customerReportError !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($customerReportError) ?>
            </div>
        <?php endif; ?>

        <?php if ($customerId): ?>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <strong>Customer Payment Transactions</strong>
                    <div class="text-secondary small">
                        Selected customer and date range
                    </div>
                </div>

                <div class="text-end">
                    <small class="text-secondary">Total Received</small>
                    <h4 class="mb-0 text-success">
                        ₹<?= number_format($customerTotal, 2) ?>
                    </h4>
                </div>
                <!-- <?php if ($customerId && $customerReportError === ''): ?>

                <a href="<?= BASE_URL ?>/reports/customer-pdf?<?= htmlspecialchars(
                      http_build_query([
                          'customer_id' => $customerId,
                          'date_from' => $dateFrom,
                          'date_to' => $dateTo
                      ]),
                      ENT_QUOTES,
                      'UTF-8'
                  ) ?>" class="btn-primary-custom">

                    <i class="fa-solid fa-file-pdf me-2"></i>
                    Download PDF

                </a>

            <?php endif; ?> -->
            </div>

            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Company Name</th>
                            <th>Order ID</th>
                            <th>Payment Date</th>
                            <th>Payment Mode</th>
                            <th>Amount Received</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($customerPayments)): ?>
                            <?php foreach ($customerPayments as $i => $payment): ?>
                                <tr>
                                    <td><?= (($customerPage ?? 1) - 1) * 10 + $i + 1 ?></td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($payment['company_name'] ?: '-') ?>
                                        </strong>
                                    </td>

                                    <td><?= htmlspecialchars($payment['order_number']) ?></td>

                                    <td>
                                        <?= date('d M Y', strtotime($payment['payment_date'])) ?>
                                    </td>

                                    <td><?= htmlspecialchars($payment['payment_mode']) ?></td>

                                    <td>
                                        <strong>
                                            ₹<?= number_format((float) $payment['amount_paid'], 2) ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    No payments found for this customer and date range.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php $reportPagination('customer', (int) ($customerPage ?? 1), (int) ($customerStats['total_rows'] ?? 0), ['customer_id' => $customerId, 'date_from' => $dateFrom, 'date_to' => $dateTo]); ?>

        <?php else: ?>

            <p class="text-secondary mb-0">
                Select a customer and generate the report to view payment details.
            </p>

        <?php endif; ?>

    </div>
</section>

<!-- DAILY PAYMENT REPORT -->
<section class="report-tab-panel" id="panel-daily" role="tabpanel" aria-labelledby="tab-daily" hidden>
    <div class="custom-card">

        <h5 class="card-title mb-4">
            <i class="fa-solid fa-calendar-day me-2"></i>
            Daily Payment Report
        </h5>

        <form method="GET" action="<?= BASE_URL ?>/reports" class="row g-3 mb-4">
            <input type="hidden" name="active_tab" value="daily">

            <div class="col-md-4">
                <label class="form-label">Select Date</label>

                <input type="date" name="daily_date" class="form-control-custom"
                    value="<?= htmlspecialchars($dailyDate) ?>" required>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn-primary-custom w-100">
                    <i class="fa-solid fa-search me-1"></i>
                    Generate
                </button>
            </div>

            <input type="hidden" name="customer_id" value="<?= htmlspecialchars((string) $customerId) ?>">

            <input type="hidden" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">

            <input type="hidden" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
        </form>

        <?php if ($dailyReportError !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($dailyReportError) ?>
            </div>
        <?php else: ?>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <strong>
                        Payments on <?= date('d M Y', strtotime($dailyDate)) ?>
                    </strong>
                    <div class="text-secondary small">
                        All payment transactions received on this date
                    </div>
                </div>

                <div class="text-end">
                    <small class="text-secondary">Total Collection</small>
                    <h4 class="mb-0 text-success">
                        ₹<?= number_format($dailyTotal, 2) ?>
                    </h4>
                </div>
                <!-- <?php if ($dailyReportError === ''): ?>

                <a href="<?= BASE_URL ?>/reports/daily-pdf?<?= http_build_query([
                      'daily_date' => $dailyDate
                  ]) ?>" class="btn-primary-custom">

                    <i class="fa-solid fa-file-pdf me-2"></i>
                    Download PDF

                </a>

            <?php endif; ?> -->
            </div>

            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Company Name</th>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Mobile</th>
                            <th>Payment Mode</th>
                            <th>Amount Received</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($dailyPayments)): ?>
                            <?php foreach ($dailyPayments as $i => $payment): ?>
                                <tr>
                                    <td><?= (($dailyPage ?? 1) - 1) * 10 + $i + 1 ?></td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($payment['company_name'] ?: '-') ?>
                                        </strong>
                                    </td>

                                    <td><?= htmlspecialchars($payment['order_number']) ?></td>

                                    <td><?= htmlspecialchars($payment['customer_name']) ?></td>

                                    <td><?= htmlspecialchars($payment['mobile_number']) ?></td>

                                    <td><?= htmlspecialchars($payment['payment_mode']) ?></td>

                                    <td>
                                        <strong>
                                            ₹<?= number_format((float) $payment['amount_paid'], 2) ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    No payments received on this date.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php $reportPagination('daily', (int) ($dailyPage ?? 1), (int) ($dailyStats['total_rows'] ?? 0), ['daily_date' => $dailyDate]); ?>

        <?php endif; ?>

    </div>
</section>

<!-- PAYMENT MODE REPORT -->
<section class="report-tab-panel" id="panel-mode" role="tabpanel" aria-labelledby="tab-mode" hidden>
    <div class="custom-card">

        <h5 class="card-title mb-4">
            <i class="fa-solid fa-wallet me-2"></i>
            Payment Mode Report
        </h5>

        <form method="GET" action="<?= BASE_URL ?>/reports" class="row g-3 mb-4">
            <input type="hidden" name="active_tab" value="mode">

            <div class="col-md-3">
                <label class="form-label">Payment Mode</label>
                <select name="payment_mode" class="form-control-custom">
                    <option value="">All Payment Modes</option>
                    <?php foreach (($allowedPaymentModes ?? []) as $mode): ?>
                        <option value="<?= htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') ?>" <?= ($paymentMode ?? '') === $mode ? 'selected' : '' ?>>
                            <?= htmlspecialchars($mode) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">From Date</label>
                <input type="date" name="mode_date_from" class="form-control-custom"
                    value="<?= htmlspecialchars($modeDateFrom ?? '') ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">To Date</label>
                <input type="date" name="mode_date_to" class="form-control-custom"
                    value="<?= htmlspecialchars($modeDateTo ?? '') ?>">
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn-primary-custom w-100">
                    <i class="fa-solid fa-search me-1"></i>
                    Generate
                </button>
            </div>

            <!-- Preserve the filters used by the other report sections. -->
            <input type="hidden" name="customer_id" value="<?= htmlspecialchars((string) $customerId) ?>">
            <input type="hidden" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
            <input type="hidden" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
            <input type="hidden" name="daily_date" value="<?= htmlspecialchars($dailyDate) ?>">
        </form>

        <?php if (!empty($paymentModeReportError)): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($paymentModeReportError) ?>
            </div>
        <?php else: ?>

            <div class="row g-3 mb-4">
                <?php
                $modeSummaryMap = [];
                foreach (($modeSummary ?? []) as $summaryRow) {
                    $modeSummaryMap[$summaryRow['payment_mode']] = $summaryRow;
                }
                ?>
                <?php foreach (($allowedPaymentModes ?? []) as $mode): ?>
                    <?php
                    $summaryRow = $modeSummaryMap[$mode] ?? [];
                    $summaryAmount = (float) ($summaryRow['total_amount'] ?? 0);
                    $summaryCount = (int) ($summaryRow['transaction_count'] ?? 0);
                    ?>
                    <div class="col-md-3 col-sm-6">
                        <div class="p-3 rounded border h-100">
                            <small class="text-secondary"><?= htmlspecialchars($mode) ?> Collection</small>
                            <h4 class="mt-2 mb-1 text-success">
                                ₹<?= number_format($summaryAmount, 2) ?>
                            </h4>
                            <small class="text-secondary">
                                <?= number_format($summaryCount) ?> transactions
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <strong>
                        <?= $paymentMode !== '' ? htmlspecialchars($paymentMode) : 'All Payment Modes' ?>
                        Transactions
                    </strong>
                    <div class="text-secondary small">
                        <?= $modeDateFrom !== '' ? date('d M Y', strtotime($modeDateFrom)) : 'All dates' ?>
                        to
                        <?= $modeDateTo !== '' ? date('d M Y', strtotime($modeDateTo)) : 'All dates' ?>
                    </div>
                </div>

                <div class="text-end">
                    <small class="text-secondary">Total Received</small>
                    <h4 class="mb-0 text-success">
                        ₹<?= number_format((float) $modeTotal, 2) ?>
                    </h4>
                </div>
            </div>

            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Company Name</th>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Payment Date</th>
                            <th>Payment Mode</th>
                            <th>Amount Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($modePayments)): ?>
                            <?php foreach ($modePayments as $i => $payment): ?>
                                <tr>
                                    <td><?= (($modePage ?? 1) - 1) * 10 + $i + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($payment['company_name'] ?: '-') ?></strong></td>
                                    <td><?= htmlspecialchars($payment['order_number']) ?></td>
                                    <td><?= htmlspecialchars($payment['customer_name']) ?></td>
                                    <td><?= date('d M Y', strtotime($payment['payment_date'])) ?></td>
                                    <td><?= htmlspecialchars($payment['payment_mode']) ?></td>
                                    <td>
                                        <strong>₹<?= number_format((float) $payment['amount_paid'], 2) ?></strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    No payment transactions found for the selected filters.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php $reportPagination('mode', (int) ($modePage ?? 1), (int) ($modeStats['total_rows'] ?? 0), ['payment_mode' => $paymentMode, 'mode_date_from' => $modeDateFrom, 'mode_date_to' => $modeDateTo]); ?>

        <?php endif; ?>

        <!-- Payment Mode PDF download will be enabled later, as requested. -->

    </div>
</section>

<!-- DAILY PRINTING REPORT -->
<section class="report-tab-panel" id="panel-printing" role="tabpanel" aria-labelledby="tab-printing" hidden>
    <div class="custom-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h5 class="card-title mb-1"><i class="fa-solid fa-print me-2"></i>Printing Report</h5>
                <small class="text-secondary">Daily printing progress by order item</small>
            </div>
        </div>

        <form method="GET" action="<?= BASE_URL ?>/reports" class="row g-3 mb-4">
            <input type="hidden" name="active_tab" value="printing">
            <div class="col-md-4">
                <label class="form-label">Select Printing Date</label>
                <input type="date" name="printing_date" class="form-control-custom"
                    value="<?= htmlspecialchars($printingDate ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="col-md-5">
                <label class="form-label">Search Printing Details</label>
                <input type="search" name="printing_search" id="printingReportSearch" class="form-control-custom"
                    placeholder="Search product, job name, date or customer..."
                    value="<?= htmlspecialchars($printingSearch ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="100"
                    autocomplete="off">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn-primary-custom w-100">
                    <i class="fa-solid fa-filter me-1"></i> Generate
                </button>
            </div>
        </form>

        <?php if (!empty($printingReportError)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($printingReportError) ?></div>
        <?php endif; ?>
        <?php if (!empty($printingSaved)): ?>
            <div class="alert alert-success"><i class="fa-solid fa-check-circle me-2"></i>Printing progress saved
                successfully.</div>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-md-4 col-sm-6">
                <div class="p-3 rounded border h-100">
                    <small class="text-secondary">Total Quantity</small>
                    <h3 class="mb-0 mt-2"><?= number_format((int) ($printingTotals['quantity'] ?? 0)) ?></h3>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="p-3 rounded border h-100">
                    <small class="text-secondary">Total Front</small>
                    <h3 class="mb-0 mt-2"><?= number_format((int) ($printingTotals['front'] ?? 0)) ?></h3>
                    <small class="text-secondary">Prints</small>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="p-3 rounded border h-100">
                    <small class="text-secondary">Total Front &amp; Back</small>
                    <h3 class="mb-0 mt-2"><?= number_format((int) ($printingTotals['front_back'] ?? 0)) ?></h3>
                    <small class="text-secondary">Prints (quantity × 2)</small>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/reports/printing-save" id="printingProgressForm">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="printing_date"
                value="<?= htmlspecialchars($printingDate ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="printing_page" value="<?= (int) ($printingPage ?? 1) ?>">
            <input type="hidden" name="printing_search"
                value="<?= htmlspecialchars($printingSearch ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <strong>Printing Details</strong>
                    <div class="small text-secondary">Printed values are saved separately for each date.</div>
                </div>
                <button type="submit" class="btn-primary-custom" <?= empty($printingRows) ? 'disabled' : '' ?>>
                    <i class="fa-solid fa-floppy-disk me-2"></i>Save Printing Progress
                </button>
            </div>

            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Job Name</th>
                            <th>Date</th>
                            <th>Company Name</th>
                            <th>Quantity</th>
                            <th>Printing Type</th>
                            <th>Prints</th>
                            <th style="min-width:130px;">Printed</th>
                            <th>Remaining</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($printingRows)): ?>
                            <?php foreach ($printingRows as $i => $row): ?>
                                <tr>
                                    <td><?= (($printingPage ?? 1) - 1) * 10 + $i + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($row['product_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars(($row['job_name'] ?? '') !== '' ? $row['job_name'] : '-', ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td><?= !empty($row['order_date']) ? date('d M Y', strtotime($row['order_date'])) : '-' ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['company_name'] ?: $row['customer_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td><?= number_format((int) $row['quantity']) ?></td>
                                    <td>
                                        <span
                                            class="badge <?= $row['printing_side'] === 'Front & Back' ? 'bg-info text-dark' : 'bg-primary' ?>">
                                            <?= htmlspecialchars($row['printing_side'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><strong><?= number_format((int) $row['prints']) ?></strong></td>
                                    <td>
                                        <input type="number" class="form-control-custom printing-quantity-input"
                                            name="printed[<?= (int) $row['order_item_id'] ?>]" value="0" min="0"
                                            max="<?= (int) $row['max_printable_today'] ?>" step="1"
                                            data-remaining="<?= (int) $row['max_printable_today'] ?>" required>
                                    </td>
                                    <td>
                                        <strong
                                            class="printing-remaining-value <?= (int) $row['remaining'] > 0 ? 'text-danger' : 'text-success' ?>">
                                            <?= number_format((int) $row['remaining']) ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-secondary">
                                    No outstanding Front or Front &amp; Back printing items for this date.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="small text-secondary mt-3">
                Enter only the additional prints completed since the last save. The field resets to 0 after
                saving or reloading; Remaining already includes all previously saved progress.
            </div>
        </form>
        <?php $reportPagination('printing', (int) ($printingPage ?? 1), (int) ($printingStats['total_rows'] ?? 0), ['printing_date' => $printingDate, 'printing_search' => $printingSearch]); ?>
    </div>
</section>


<script>
    // Auto-search the complete server-side printing report after the user pauses typing.
    (function () {
        const searchInput = document.getElementById('printingReportSearch');
        if (!searchInput) return;

        const searchForm = searchInput.form;
        if (!searchForm) return;

        let searchTimer = null;
        searchInput.addEventListener('input', function () {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                const pageInput = searchForm.querySelector('input[name="printing_page"]');
                if (pageInput) pageInput.remove();
                if (typeof searchForm.requestSubmit === 'function') {
                    searchForm.requestSubmit();
                } else {
                    searchForm.submit();
                }
            }, 450);
        });
    })();
</script>

<script>
    // The input is an additional quantity. Never allow it to exceed the
    // remaining balance already calculated from previously saved progress.
    (function () {
        document.querySelectorAll('.printing-quantity-input').forEach(function (input) {
            input.addEventListener('input', function () {
                const remainingBeforeEntry = Number(input.dataset.remaining || 0);
                let additional = Math.max(0, Number.parseInt(input.value || '0', 10) || 0);

                if (additional > remainingBeforeEntry) {
                    additional = remainingBeforeEntry;
                    input.value = String(additional);
                }

                const remaining = Math.max(0, remainingBeforeEntry - additional);
                const cell = input.closest('tr').querySelector('.printing-remaining-value');
                if (cell) {
                    cell.textContent = remaining.toLocaleString('en-IN');
                    cell.classList.toggle('text-danger', remaining > 0);
                    cell.classList.toggle('text-success', remaining === 0);
                }
            });
        });
    })();
</script>

<script>
    (function () {
        const buttons = document.querySelectorAll('[data-report-tab]');
        const panels = {
            customer: document.getElementById('panel-customer'),
            daily: document.getElementById('panel-daily'),
            mode: document.getElementById('panel-mode'),
            printing: document.getElementById('panel-printing')
        };

        function activateReportTab(tabName) {
            if (!panels[tabName]) tabName = 'customer';

            buttons.forEach(function (button) {
                const isActive = button.dataset.reportTab === tabName;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                button.setAttribute('tabindex', isActive ? '0' : '-1');
            });

            Object.keys(panels).forEach(function (name) {
                panels[name].hidden = name !== tabName;
            });
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                activateReportTab(button.dataset.reportTab);
            });
        });

        activateReportTab(<?php echo json_encode($activeReportTab); ?>);
    })();
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>