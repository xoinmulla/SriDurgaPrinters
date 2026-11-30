<?php

class CustomerController extends Controller
{
    private CustomerOps $customerOps;
    private CustomerModule $customerModule;
    private CustomerBillOps $customerBillOps;

    public function __construct()
    {
        $database = new Database();

        $this->customerOps = new CustomerOps(
            $database->connect()
        );

        $this->customerModule = new CustomerModule();
        $this->customerBillOps = new CustomerBillOps(
            $database->connect()
        );
    }

    // Customer listing

    // Customer listing with pagination
    public function index()
    {
        $search = trim($_GET['q'] ?? '');

        // Pending amount filter
        $pendingFilter = $_GET['pending_filter'] ?? 'all';

        if (!in_array($pendingFilter, ['all', 'pending'], true)) {
            $pendingFilter = 'all';
        }

        $pendingOnly = ($pendingFilter === 'pending');

        // Pagination settings
        $perPage = 10;
        $page = max(1, (int) ($_GET['page'] ?? 1));

        // Get total matching customers
        $totalCustomers = $this->customerOps->getCount(
            $search,
            '',
            $pendingOnly
        );

        $totalPages = max(
            1,
            (int) ceil($totalCustomers / $perPage)
        );

        $page = min($page, $totalPages);

        $offset = ($page - 1) * $perPage;

        // Get customers for current page
        $customers = $this->customerOps->getAll(
            $search,
            '',
            $perPage,
            $offset,
            $pendingOnly
        );

        $data = [
            'pageTitle' => 'Customers',
            'currentPage' => 'customers',
            'customers' => $customers,
            'search' => $search,

            // Pending filter
            'selectedPendingFilter' => $pendingFilter,

            // Pagination data
            'currentPageNumber' => $page,
            'perPage' => $perPage,
            'totalCustomers' => $totalCustomers,
            'totalPages' => $totalPages,

            'success' => $_SESSION['flash_success'] ?? '',
            'error' => $_SESSION['flash_error'] ?? ''
        ];

        unset(
            $_SESSION['flash_success'],
            $_SESSION['flash_error']
        );

        $this->view('customers/index', $data);
    }


    // Add customer form
    public function create()
    {
        $this->view('customers/create', [
            'pageTitle' => 'Add Customer',
            'currentPage' => 'customers',
            'customer' => [],
            'errors' => []
        ]);
    }

    // Save customer
    public function store()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            die('Invalid or expired form token. Refresh and try again.');
        }

        $result = $this->customerModule->validate($_POST);

        if (!empty($result['errors'])) {

            $this->view('customers/create', [
                'pageTitle' => 'Add Customer',
                'currentPage' => 'customers',
                'customer' => $result['data'],
                'errors' => $result['errors']
            ]);

            return;
        }

        $id = $this->customerOps->create($result['data']);

        $_SESSION['flash_success'] =
            'Customer added successfully! Customer ID: CUST-' .
            str_pad($id, 4, '0', STR_PAD_LEFT);

        $this->redirect('/customers');
    }

    // View individual customer
    // View individual customer
    public function viewCustomer()
    {
        $id = (int) ($_GET['id'] ?? 0);

        $customer = $this->customerOps->getById($id);

        if (!$customer) {
            http_response_code(404);
            die('Customer not found.');
        }

        // Fetch customer order and payment summary
        $summary = $this->customerOps->getCustomerSummary($id);
        $orders = $this->customerBillOps->getCustomerOrders($id);

        $this->view('customers/view', [
            'pageTitle' => 'Customer Details',
            'currentPage' => 'customers',
            'customer' => $customer,
            'summary' => $summary,
            'orders' => $orders
        ]);
    }

    // Edit customer form
    public function edit()
    {
        $id = (int) ($_GET['id'] ?? 0);

        $customer = $this->customerOps->getById($id);

        if (!$customer) {
            http_response_code(404);
            die('Customer not found.');
        }

        $this->view('customers/edit', [
            'pageTitle' => 'Edit Customer',
            'currentPage' => 'customers',
            'customer' => $customer,
            'errors' => []
        ]);
    }

    // Update customer
    public function update()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            die('Invalid or expired form token. Refresh and try again.');
        }

        $id = (int) ($_POST['id'] ?? 0);

        $existing = $this->customerOps->getById($id);

        if (!$existing) {
            http_response_code(404);
            die('Customer not found.');
        }

        $result = $this->customerModule->validate($_POST);

        if (!empty($result['errors'])) {

            $this->view('customers/edit', [
                'pageTitle' => 'Edit Customer',
                'currentPage' => 'customers',
                'customer' => array_merge(
                    $existing,
                    $result['data']
                ),
                'errors' => $result['errors']
            ]);

            return;
        }

        $this->customerOps->update($id, $result['data']);

        $_SESSION['flash_success'] =
            'Customer updated successfully!';

        $this->redirect('/customers');
    }

    private function verifyCsrf()
    {
        return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            && hash_equals(
                $_SESSION['csrf_token'],
                $_POST['csrf_token']
            );
    }
}
