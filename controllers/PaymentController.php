<?php

class PaymentController extends Controller
{
    private PaymentOps $paymentOps;
    private PaymentModule $paymentModule;

    public function __construct()
    {
        $database = new Database();

        $this->paymentOps = new PaymentOps(
            $database->connect()
        );

        $this->paymentModule = new PaymentModule(
            $this->paymentOps
        );
    }

    // ======================================
    // RENDER PAYMENT VIEWS
    // ======================================

    private function render(string $view, array $data = []): void
    {
        $file = __DIR__ . '/../views/payments/' . $view . '.php';

        if (!file_exists($file)) {
            http_response_code(404);
            exit('Payment view not found.');
        }

        extract($data);

        require $file;
    }

    // ======================================
    // CSRF VERIFICATION
    // ======================================

    private function verifyCsrf(): void
    {
        if (
            empty($_POST['csrf_token']) ||
            empty($_SESSION['csrf_token']) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $_POST['csrf_token']
            )
        ) {
            http_response_code(419);
            exit('Invalid or expired request token.');
        }
    }

    // ======================================
    // PAYMENT LIST
    // ======================================

    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');

        $status = trim($_GET['status'] ?? '');

        $payments = $this->paymentOps->getAllPayments(
            $search,
            $status
        );

        $summary = $this->paymentOps->getPaymentSummary();

        $this->render('index', [
            'pageTitle' => 'Payments',
            'currentPage' => 'payments',
            'payments' => $payments,
            'summary' => $summary,
            'search' => $search,
            'status' => $status,
            'success' => $_SESSION['success'] ?? '',
            'error' => $_SESSION['error'] ?? ''
        ]);

        unset($_SESSION['success'], $_SESSION['error']);
    }

    // ======================================
    // CREATE PAYMENT FORM
    // ======================================

    public function create(): void
    {
        $orders = $this->paymentOps->getAvailableOrders();

        $this->render('create', [
            'pageTitle' => 'Record Payment',
            'currentPage' => 'payments',
            'orders' => $orders,
            'errors' => $_SESSION['form_errors'] ?? [],
            'formData' => $_SESSION['form_data'] ?? []
        ]);

        unset($_SESSION['form_errors'], $_SESSION['form_data']);
    }

    // ======================================
    // STORE PAYMENT
    // ======================================


    public function store(): void
    {
        $this->verifyCsrf();

        $result = $this->paymentModule->validatePayment($_POST);

        if (!empty($result['errors'])) {

            $_SESSION['form_errors'] = $result['errors'];
            $_SESSION['form_data'] = $_POST;

            $this->redirect('/payments/create');
        }

        try {

            $id = $this->paymentOps->createPayment(
                $result['data']
            );

            $_SESSION['success'] =
                'Payment recorded successfully.';

            // Redirect to Payments Index after successful payment
            $this->redirect('/payments');

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $_SESSION['error'] =
                'Unable to record payment. Please check the order and try again.';

            $this->redirect('/payments/create');
        }
    }


    // ======================================
    // VIEW PAYMENT
    // ======================================

    public function viewPayment(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        $payment = $id
            ? $this->paymentOps->getPaymentById($id)
            : null;

        if (!$payment) {
            http_response_code(404);
            exit('Payment not found.');
        }

        $order = $this->paymentOps->getOrderDetails(
            (int) $payment['order_id']
        );

        $history = $this->paymentOps->getOrderPaymentHistory(
            (int) $payment['order_id']
        );

        $audit = $this->paymentOps->getPaymentAudit($id);

        $this->render('view', [
            'pageTitle' => 'Payment Details',
            'currentPage' => 'payments',
            'payment' => $payment,
            'order' => $order,
            'history' => $history,
            'audit' => $audit
        ]);
    }

    // ======================================
    // EDIT PAYMENT FORM
    // ======================================

    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        $payment = $id
            ? $this->paymentOps->getPaymentById($id)
            : null;

        if (!$payment) {
            http_response_code(404);
            exit('Payment not found.');
        }

        $this->render('edit', [
            'payment' => $payment,
            'errors' => $_SESSION['form_errors'] ?? [],
            'formData' => $_SESSION['form_data'] ?? []
        ]);

        unset($_SESSION['form_errors'], $_SESSION['form_data']);
    }

    // ======================================
    // UPDATE PAYMENT
    // ======================================

    public function update(): void
    {
        $this->verifyCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $this->redirect('/payments');
        }

        $result = $this->paymentModule->validateEdit(
            $id,
            $_POST
        );

        if (!empty($result['errors'])) {

            $_SESSION['form_errors'] = $result['errors'];
            $_SESSION['form_data'] = $_POST;

            $this->redirect('/payments/edit?id=' . $id);
        }

        try {

            $this->paymentOps->updatePayment(
                $id,
                $result['data']
            );

            $_SESSION['success'] =
                'Payment updated successfully.';

            $this->redirect('/payments/view?id=' . $id);

        } catch (Throwable $e) {

            error_log($e->getMessage());

            $_SESSION['error'] =
                'Unable to update payment.';

            $this->redirect('/payments/edit?id=' . $id);
        }
    }
}
