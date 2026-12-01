<?php
require __DIR__ . '/../layouts/header.php';

$customers = $customers ?? [];
$cities = $cities ?? [];
?>

<style>
    /* Clickable customer rows */
    .customer-row {
        cursor: pointer;
        transition: background-color 0.2s ease;
    }

    .customer-row:hover {
        background: #F5F2FD !important;
    }

    .customer-row:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: -2px;
    }

    /* Edit button */
    .customer-edit-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 12px;
        font-size: 11px;
        white-space: nowrap;
    }
</style>

<div class="page-heading">

    <div>
        <h1>Customers</h1>
        <p>Manage your customer details and history</p>
    </div>

    <a href="<?= BASE_URL ?>/customers/create" class="btn-primary-custom">
        <i class="fa-solid fa-plus me-2"></i>
        Add Customer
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

<div class="custom-card">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <h5 class="card-title mb-0">Customer List</h5>
    </div>

    <!-- Search and Filter -->


    <form method="GET" action="<?= BASE_URL ?>/customers" id="customerSearchForm" class="row g-3 mb-4">

        <div class="col-lg-9">
            <input type="text" id="customerSearch" name="q" class="form-control-custom"
                placeholder="Search by name, company or mobile..."
                value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
        </div>

        <div class="col-lg-3">
            <select name="pending_filter" id="pendingFilter" class="form-select-custom">
                <option value="all" <?= ($selectedPendingFilter ?? 'all') === 'all' ? 'selected' : '' ?>>
                    All Customers
                </option>

                <option value="pending" <?= ($selectedPendingFilter ?? 'all') === 'pending' ? 'selected' : '' ?>>
                    Pending Amount
                </option>
            </select>
        </div>

    </form>


    <!-- Customer Table -->

    <div class="table-responsive">

        <table class="custom-table">

            <thead>
                <tr>
                    <th>NO</th>
                    <th>Customer Name</th>
                    <th>Company Name</th>
                    <th>Mobile Number</th>
                    <th>City</th>
                    <th>Pending Balance</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($customers)): ?>

                    <?php foreach ($customers as $index => $customer): ?>

                        <?php
                        $customerId = (int) $customer['id'];

                        $viewUrl = BASE_URL . '/customers/view?id=' . $customerId;

                        $editUrl = BASE_URL . '/customers/edit?id=' . $customerId;

                        $pendingBalance = (float) (
                            $customer['pending_balance'] ?? 0
                        );
                        ?>

                        <tr class="customer-row" data-view-url="<?= htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="0" role="link"
                            aria-label="View details for <?= htmlspecialchars($customer['customer_name'], ENT_QUOTES, 'UTF-8') ?>">

                            <!-- Sl no -->
                            <td>
                                <?= (($currentPageNumber - 1) * $perPage) + $index + 1 ?>
                            </td>

                            <!-- Customer Name -->
                            <td>
                                <strong>
                                    <?= htmlspecialchars($customer['customer_name']) ?>
                                </strong>
                            </td>

                            <!-- Company Name -->
                            <td>
                                <?= htmlspecialchars($customer['company_name'] ?: '-') ?>
                            </td>

                            <!-- Mobile Number -->
                            <td>
                                <?= htmlspecialchars($customer['mobile_number']) ?>
                            </td>

                            <!-- City -->
                            <td>
                                <?= htmlspecialchars($customer['city']) ?>
                            </td>

                            <!-- Pending Balance -->
                            <td>
                                <strong class="<?= $pendingBalance > 0 ? 'text-danger' : 'text-success' ?>">
                                    ₹<?= number_format($pendingBalance, 2) ?>
                                </strong>
                            </td>

                            <!-- Actions -->
                            <td>
                                <a href="<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    class="btn-outline-custom customer-edit-btn" title="Edit Customer">
                                    <i class="fa-solid fa-pen"></i>
                                    Edit
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-5">

                            <i class="fa-solid fa-users fa-2x mb-3 text-secondary"></i>

                            <h6>No customers found</h6>

                            <small class="text-secondary">
                                Add your first customer to get started.
                            </small>

                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <!-- Pagination -->

    <?php
    $startRecord = $totalCustomers > 0
        ? (($currentPageNumber - 1) * $perPage) + 1
        : 0;

    $endRecord = min(
        $currentPageNumber * $perPage,
        $totalCustomers
    );

    $paginationUrl = function ($page) use ($search, $selectedPendingFilter) {
        return BASE_URL . '/customers?' . http_build_query([
            'page' => $page,
            'q' => $search,
            'pending_filter' => $selectedPendingFilter
        ]);
    };
    ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-4">

        <small class="text-secondary">
            Showing <?= $startRecord ?>–<?= $endRecord ?>
            of <?= $totalCustomers ?> customers
        </small>

        <?php if ($totalPages > 1): ?>

            <nav aria-label="Customer pagination">

                <ul class="pagination mb-0">

                    <!-- Previous -->
                    <li class="page-item <?= $currentPageNumber <= 1 ? 'disabled' : '' ?>">

                        <a class="page-link" href="<?= $currentPageNumber > 1
                            ? htmlspecialchars($paginationUrl($currentPageNumber - 1))
                            : '#' ?>">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>

                    </li>

                    <!-- Page Numbers -->

                    <?php
                    $startPage = max(1, $currentPageNumber - 2);

                    $endPage = min(
                        $totalPages,
                        $currentPageNumber + 2
                    );
                    ?>

                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                        <li class="page-item <?= $i === $currentPageNumber ? 'active' : '' ?>">

                            <a class="page-link" href="<?= htmlspecialchars($paginationUrl($i)) ?>">
                                <?= $i ?>
                            </a>

                        </li>

                    <?php endfor; ?>

                    <!-- Next -->
                    <li class="page-item <?= $currentPageNumber >= $totalPages ? 'disabled' : '' ?>">

                        <a class="page-link" href="<?= $currentPageNumber < $totalPages
                            ? htmlspecialchars($paginationUrl($currentPageNumber + 1))
                            : '#' ?>">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>

                    </li>

                </ul>

            </nav>

        <?php endif; ?>

    </div>

</div>

<!-- Customer Row Click Functionality -->

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const customerRows = document.querySelectorAll('.customer-row');

        customerRows.forEach(function (row) {

            // Open customer details on row click
            row.addEventListener('click', function (event) {

                // Ignore clicks on links, buttons and form controls
                if (event.target.closest('a, button, input, select, textarea')) {
                    return;
                }

                const url = row.dataset.viewUrl;

                if (url) {
                    window.location.href = url;
                }

            });

            // Keyboard accessibility
            row.addEventListener('keydown', function (event) {

                if (event.key === 'Enter' || event.key === ' ') {

                    event.preventDefault();

                    const url = row.dataset.viewUrl;

                    if (url) {
                        window.location.href = url;
                    }

                }

            });

        });

    });
</script>
<script>

    document.addEventListener('DOMContentLoaded', function () {

        const searchForm = document.getElementById('customerSearchForm');
        const searchInput = document.getElementById('customerSearch');
        const pendingFilter = document.getElementById('pendingFilter');

        let searchTimeout;

        // Automatically search while typing
        searchInput.addEventListener('input', function () {

            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(function () {

                // Reset pagination when searching
                const pageInput = searchForm.querySelector('[name="page"]');

                if (pageInput) {
                    pageInput.remove();
                }

                searchForm.submit();

            }, 400);

        });

        // Automatically apply pending balance filter
        pendingFilter.addEventListener('change', function () {

            clearTimeout(searchTimeout);
            searchForm.submit();

        });

    });

</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>