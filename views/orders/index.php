<?php
require __DIR__ . '/../layouts/header.php';
?>

<style>
    .order-row {
        cursor: pointer;
        transition: background-color 0.2s ease;
    }

    .order-row:hover {
        background-color: #f5f1ff;
    }

    .order-row:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: -2px;
    }

    .order-bill-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        white-space: nowrap;
    }

    .order-product-list {
        line-height: 1.8;
    }

    #orderSearch {
        width: 100%;
    }
</style>

<div class="page-heading">
    <div>
        <h1>Orders</h1>
        <p>Manage printing orders and customer transactions</p>
    </div>

    <a href="<?= BASE_URL ?>/orders/create" class="btn-primary-custom">
        <i class="fa-solid fa-plus me-2"></i>
        Create Order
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

    <h5 class="card-title mb-4">Order List</h5>

    <!-- SEARCH -->
    <form method="GET" action="<?= BASE_URL ?>/orders" id="orderSearchForm" class="mb-4">
        <input type="text" id="orderSearch" name="q" class="form-control-custom"
            placeholder="Search order ID, customer, company, mobile or product..."
            value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
    </form>

    <!-- ORDER TABLE -->
    <div class="table-responsive">

        <table class="custom-table">

            <thead>
                <tr>
                    <th>NO</th>
                    <th>Company Name</th>
                    <th>Product Name</th>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Order Date</th>
                    <th>Product Amount</th>
                    <th>Bills</th>
                </tr>
            </thead>

            <tbody id="ordersTableBody">

                <?php if (!empty($orders)): ?>

                    <?php foreach ($orders as $index => $order): ?>

                        <?php
                        $viewUrl = BASE_URL . '/orders/view?id=' . (int) $order['id'];
                        $billUrl = BASE_URL . '/orders/bill?id=' . (int) $order['id'];
                        $hasGst = (int) ($order['gst_status'] ?? 0) === 1;

                        $amount = (
                            isset($order['payable_amount']) &&
                            (float) $order['payable_amount'] > 0
                        )
                            ? (float) $order['payable_amount']
                            : (float) $order['total_amount'];
                        ?>

                        <tr class="order-row" data-view-url="<?= htmlspecialchars($viewUrl, ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="0" role="link"
                            aria-label="View order <?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?>">

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    $order['company_name'] ?? '—',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?: '—' ?>
                            </td>

                            <td class="order-product-list">
                                <?= !empty($order['product_names'])
                                    ? nl2br(htmlspecialchars($order['product_names'], ENT_QUOTES, 'UTF-8'))
                                    : '—' ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $order['customer_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $order['mobile_number'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= date('d M Y', strtotime($order['order_date'])) ?>
                            </td>

                            <td>
                                ₹<?= number_format($amount, 2) ?>
                            </td>

                            <td>
                                <a href="<?= htmlspecialchars($billUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    class="btn-outline-custom btn-sm order-bill-link" onclick="event.stopPropagation();"
                                    title="<?= $hasGst ? 'Generate GST Tax Invoice' : 'Generate Cash Bill' ?>">
                                    <i class="fa-solid fa-file-invoice"></i>
                                    <?= $hasGst ? 'GST Bill' : 'Cash Bill' ?>
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center py-5">
                            No orders found. Create your first order.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <div class="mt-4 text-secondary small" id="ordersCount">
        Showing <?= count($orders) ?> orders
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const searchInput = document.getElementById('orderSearch');
        const searchForm = document.getElementById('orderSearchForm');
        const tableBody = document.getElementById('ordersTableBody');
        const ordersCount = document.getElementById('ordersCount');

        let searchTimeout = null;
        let activeRequest = null;

        // Escape user/database values before inserting into HTML
        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (char) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[char];
            });
        }

        // Attach row navigation
        function attachRowEvents() {

            document.querySelectorAll('.order-row').forEach(function (row) {

                row.addEventListener('click', function (event) {

                    if (event.target.closest('a, button')) {
                        return;
                    }

                    window.location.href = row.dataset.viewUrl;
                });

                row.addEventListener('keydown', function (event) {

                    if (
                        (event.key === 'Enter' || event.key === ' ') &&
                        !event.target.closest('a, button')
                    ) {
                        event.preventDefault();
                        window.location.href = row.dataset.viewUrl;
                    }

                });

            });
        }

        // Render search results
        function renderOrders(orders) {

            if (!orders.length) {

                tableBody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center py-5">
                        No matching orders found.
                    </td>
                </tr>
            `;

                ordersCount.textContent = 'Showing 0 orders';
                return;
            }

            let html = '';

            orders.forEach(function (order, index) {

                const viewUrl =
                    '<?= BASE_URL ?>/orders/view?id=' +
                    encodeURIComponent(order.id);

                const billUrl =
                    '<?= BASE_URL ?>/orders/bill?id=' +
                    encodeURIComponent(order.id);

                const hasGst = Number(order.gst_status) === 1;

                const amount =
                    Number(order.payable_amount) > 0
                        ? Number(order.payable_amount)
                        : Number(order.total_amount || 0);

                const products = order.product_names
                    ? escapeHtml(order.product_names).replace(/\n/g, '<br>')
                    : '—';

                const formattedDate = order.order_date
                    ? new Date(order.order_date + 'T00:00:00')
                        .toLocaleDateString('en-IN', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        })
                    : '—';

                html += `
                <tr
                    class="order-row"
                    data-view-url="${escapeHtml(viewUrl)}"
                    tabindex="0"
                    role="link"
                    aria-label="View order ${escapeHtml(order.order_number)}"
                >

                    <td>${index + 1}</td>

                    <td>
                        ${escapeHtml(order.company_name || '—')}
                    </td>

                    <td class="order-product-list">
                        ${products}
                    </td>

                    <td>
                        ${escapeHtml(order.customer_name)}
                    </td>

                    <td>
                        ${escapeHtml(order.mobile_number)}
                    </td>

                    <td>
                        ${escapeHtml(formattedDate)}
                    </td>

                    <td>
                        ₹${amount.toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                })}
                    </td>

                    <td>
                        <a
                            href="${escapeHtml(billUrl)}"
                            class="btn-outline-custom btn-sm order-bill-link"
                            title="${hasGst ? 'Generate GST Tax Invoice' : 'Generate Cash Bill'}"
                        >
                            <i class="fa-solid fa-file-invoice"></i>
                            ${hasGst ? 'GST Bill' : 'Cash Bill'}
                        </a>
                    </td>

                </tr>
            `;
            });

            tableBody.innerHTML = html;

            ordersCount.textContent =
                'Showing ' + orders.length + ' orders';

            attachRowEvents();
        }

        // AJAX search
        async function searchOrders() {

            const searchValue = searchInput.value.trim();

            const url = new URL(searchForm.action, window.location.origin);

            url.searchParams.set('q', searchValue);
            url.searchParams.set('ajax', '1');

            if (activeRequest) {
                activeRequest.abort();
            }

            activeRequest = new AbortController();

            try {

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: activeRequest.signal
                });

                if (!response.ok) {
                    throw new Error('Unable to load orders.');
                }

                const data = await response.json();

                renderOrders(data.orders || []);

                // Keep the search URL shareable and refresh-safe.
                const pageUrl = new URL(searchForm.action, window.location.origin);

                if (searchValue !== '') {
                    pageUrl.searchParams.set('q', searchValue);
                }

                window.history.replaceState({}, '', pageUrl.toString());

            } catch (error) {

                if (error.name !== 'AbortError') {
                    console.error('Order search error:', error);
                }

            }
        }

        // Search automatically while typing
        searchInput.addEventListener('input', function () {

            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(function () {
                searchOrders();
            }, 350);

        });

        // Enter also performs the search immediately
        searchForm.addEventListener('submit', function (event) {

            event.preventDefault();

            clearTimeout(searchTimeout);

            searchOrders();
        });

        attachRowEvents();

    });
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>