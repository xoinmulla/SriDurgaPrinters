<?php

class OrderController extends Controller
{
    private OrderOps $orderOps;
    private OrderModule $orderModule;

    public function __construct()
    {
        $database = new Database();

        $this->orderOps = new OrderOps(
            $database->connect()
        );

        $this->orderModule = new OrderModule(
            $this->orderOps
        );
    }

    // --------------------------------
    // ORDER LISTING
    // --------------------------------


    public function index()
    {
        $search = trim($_GET['q'] ?? '');

        $orders = $this->orderOps->getAll($search);

        // AJAX search response
        if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
            header('Content-Type: application/json; charset=utf-8');

            echo json_encode([
                'orders' => $orders,
                'count' => count($orders)
            ]);

            return;
        }

        $this->view('orders/index', [
            'pageTitle' => 'Orders',
            'currentPage' => 'orders',
            'orders' => $orders,
            'search' => $search,
            'success' => $_SESSION['flash_success'] ?? '',
            'error' => $_SESSION['flash_error'] ?? ''
        ]);

        unset(
            $_SESSION['flash_success'],
            $_SESSION['flash_error']
        );
    }


    // --------------------------------
    // CREATE ORDER FORM
    // --------------------------------

    public function create()
    {
        $this->view('orders/create', [
            'pageTitle' => 'Create Order',
            'currentPage' => 'orders',
            'customers' => $this->orderOps->getCustomers(),
            'products' => $this->orderOps->getProducts(),
            'pricingSettings' =>
                $this->orderOps->getPricingSettings(),
            'errors' => [],
            'formData' => []
        ]);
    }

    // --------------------------------
    // SAVE NEW ORDER
    // --------------------------------

    public function store()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            die('Invalid form token. Refresh and try again.');
        }

        $result = $this->orderModule->validateOrder($_POST);

        if (!empty($result['errors'])) {

            $this->view('orders/create', [
                'pageTitle' => 'Create Order',
                'currentPage' => 'orders',
                'customers' => $this->orderOps->getCustomers(),
                'products' => $this->orderOps->getProducts(),
                'pricingSettings' =>
                    $this->orderOps->getPricingSettings(),
                'errors' => $result['errors'],
                'formData' => $_POST
            ]);

            return;
        }

        try {

            $orderId = $this->orderOps->createOrder(
                $result['data'],
                $result['items'],
                $result['additionalWork']
            );

            $_SESSION['flash_success'] =
                'Order created successfully!';

            $this->redirect('/orders');

        } catch (Throwable $e) {

            error_log(
                'Order creation error: ' . $e->getMessage()
            );

            $_SESSION['flash_error'] =
                'Unable to create order. Please try again.';

            $this->redirect('/orders/create');
        }
    }

    // --------------------------------
    // VIEW ORDER
    // --------------------------------

    public function viewOrder()
    {
        $id = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id <= 0) {
            http_response_code(404);
            die('Invalid order ID.');
        }

        $order = $this->orderOps->getById($id);

        if (!$order) {
            http_response_code(404);
            die('Order not found.');
        }

        $this->view('orders/view', [
            'pageTitle' => 'Order Details',
            'currentPage' => 'orders',
            'order' => $order
        ]);
    }

    // --------------------------------
    // CSRF VALIDATION
    // --------------------------------

    private function verifyCsrf()
    {
        return isset(
            $_POST['csrf_token'],
            $_SESSION['csrf_token']
        ) && hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        );
    }
}
