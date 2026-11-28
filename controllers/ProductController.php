
<?php

class ProductController extends Controller
{
    private ProductOps $productOps;
    private ProductModule $productModule;

    public function __construct()
    {
        $database = new Database();

        $this->productOps = new ProductOps(
            $database->connect()
        );

        $this->productModule = new ProductModule();
    }

    // Product listing
    public function index()
    {
        $search = trim($_GET['q'] ?? '');

        $this->view('products/index', [
            'pageTitle' => 'Products',
            'currentPage' => 'products',
            'products' => $this->productOps->getAll($search),
            'search' => $search,
            'totalProducts' => $this->productOps->getTotal(),
            'pricingSettings' => $this->productOps->getPricingSettings(),
            'success' => $_SESSION['flash_success'] ?? '',
            'error' => $_SESSION['flash_error'] ?? ''
        ]);

        unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    // Add product form
    public function create()
    {
        $this->view('products/create', [
            'pageTitle' => 'Add Product',
            'currentPage' => 'products',
            'product' => [],
            'errors' => []
        ]);
    }

    // Save product
    public function store()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            die('Invalid form token. Refresh and try again.');
        }

        $result = $this->productModule->validate($_POST);

        if (!empty($result['errors'])) {
            $this->view('products/create', [
                'pageTitle' => 'Add Product',
                'currentPage' => 'products',
                'product' => $result['data'],
                'errors' => $result['errors']
            ]);
            return;
        }

        try {
            $this->productOps->create($result['data']);

            $_SESSION['flash_success'] =
                'Product added successfully!';

            $this->redirect('/products');

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors = [
                    'product_name' => 'This product already exists.'
                ];

                $this->view('products/create', [
                    'pageTitle' => 'Add Product',
                    'currentPage' => 'products',
                    'product' => $result['data'],
                    'errors' => $errors
                ]);
                return;
            }

            throw $e;
        }
    }

    // View product
    public function viewProduct()
    {
        $id = (int)($_GET['id'] ?? 0);
        $product = $this->productOps->getById($id);

        if (!$product) {
            http_response_code(404);
            die('Product not found.');
        }

        $this->view('products/view', [
            'pageTitle' => 'Product Details',
            'currentPage' => 'products',
            'product' => $product
        ]);
    }

    // Edit product
    public function edit()
    {
        $id = (int)($_GET['id'] ?? 0);
        $product = $this->productOps->getById($id);

        if (!$product) {
            http_response_code(404);
            die('Product not found.');
        }

        $this->view('products/edit', [
            'pageTitle' => 'Edit Product',
            'currentPage' => 'products',
            'product' => $product,
            'errors' => []
        ]);
    }

    // Update product
    public function update()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            die('Invalid form token. Refresh and try again.');
        }

        $id = (int)($_POST['id'] ?? 0);
        $existing = $this->productOps->getById($id);

        if (!$existing) {
            http_response_code(404);
            die('Product not found.');
        }

        $result = $this->productModule->validate($_POST);

        if (!empty($result['errors'])) {
            $this->view('products/edit', [
                'pageTitle' => 'Edit Product',
                'currentPage' => 'products',
                'product' => array_merge(
                    $existing,
                    $result['data']
                ),
                'errors' => $result['errors']
            ]);
            return;
        }

        try {
            $this->productOps->update($id, $result['data']);

            $_SESSION['flash_success'] =
                'Product updated successfully!';

            $this->redirect('/products');

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors = [
                    'product_name' => 'This product name already exists.'
                ];

                $this->view('products/edit', [
                    'pageTitle' => 'Edit Product',
                    'currentPage' => 'products',
                    'product' => array_merge(
                        $existing,
                        $result['data']
                    ),
                    'errors' => $errors
                ]);
                return;
            }

            throw $e;
        }
    }

    // Update half cutting setting
    
    // Update all pricing settings
    public function updatePricing()
    {
        if (!$this->verifyCsrf()) {
            http_response_code(419);
            die('Invalid form token. Refresh and try again.');
        }

        $result = $this->productModule
            ->validatePricingSettings($_POST);

        if (!empty($result['errors'])) {

            $_SESSION['flash_error'] =
                'Please enter valid prices for all services.';

            $this->redirect('/products');
        }

        try {

            foreach ($result['prices'] as $key => $price) {

                $this->productOps->updatePricingSetting(
                    $key,
                    $price
                );

            }

            $_SESSION['flash_success'] =
                'All pricing settings updated successfully!';

        } catch (PDOException $e) {

            $_SESSION['flash_error'] =
                'Unable to update pricing settings.';

        }

        $this->redirect('/products');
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
