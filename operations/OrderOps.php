<?php

class OrderOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    // Get customers for dropdown
    public function getCustomers()
    {
        $stmt = $this->conn->query(
            "SELECT id, customer_name, company_name,
                    mobile_number, address, city, gst_number
             FROM customers
             ORDER BY customer_name ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get customer by ID
    public function getCustomerById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM customers WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get products for dropdown
    public function getProducts()
    {
        $stmt = $this->conn->query(
            "SELECT id, product_name, price, front_back_price
             FROM products
             WHERE status = 'active'
             ORDER BY product_name ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get a product by ID
    public function getProductById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT id, product_name, price, front_back_price
             FROM products
             WHERE id = :id AND status = 'active'"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get current service pricing
    public function getPricingSettings()
    {
        $stmt = $this->conn->query(
            "SELECT setting_key, setting_value
             FROM pricing_settings"
        );

        $settings = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $settings[$row['setting_key']] =
                (float) $row['setting_value'];
        }

        return $settings;
    }

    // Generate unique order number
    public function generateOrderNumber()
    {
        do {
            $number = 'SDP-' . date('ymd') . '-' .
                strtoupper(bin2hex(random_bytes(3)));

            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM orders
                 WHERE order_number = :number"
            );

            $stmt->execute(['number' => $number]);

        } while ((int) $stmt->fetchColumn() > 0);

        return $number;
    }

    // Create order with items and additional work
    public function createOrder($order, $items, $additionalWork)
    {
        $this->conn->beginTransaction();

        try {

            // INSERT MAIN ORDER
            $stmt = $this->conn->prepare(
                "INSERT INTO orders (
                    order_number,
                    customer_id,
                    order_date,
                    product_amount,
                    half_cutting_amount,
                    lamination_amount,
                    creasing_amount,
                    total_amount,
                    gst_status,
                    gst_type,
                    gst_rate,
                    gst_amount,
                    payable_amount,
                    calculation_status,
                    remarks
                ) VALUES (
                    :order_number,
                    :customer_id,
                    :order_date,
                    :product_amount,
                    :half_cutting_amount,
                    :lamination_amount,
                    :creasing_amount,
                    :total_amount,
                    :gst_status,
                    :gst_type,
                    :gst_rate,
                    :gst_amount,
                    :payable_amount,
                    :calculation_status,
                    :remarks
                )"
            );

            $stmt->execute([
                'order_number' => $order['order_number'],
                'customer_id' => $order['customer_id'],
                'order_date' => $order['order_date'],
                'product_amount' => $order['product_amount'],
                'half_cutting_amount' => $order['half_cutting_amount'],
                'lamination_amount' => $order['lamination_amount'],
                'creasing_amount' => $order['creasing_amount'],
                'total_amount' => $order['total_amount'],
                'calculation_status' => $order['calculation_status'],
                'remarks' => $order['remarks'],
                'gst_status' => $order['gst_status'],
                'gst_type' => $order['gst_type'] ?? 'none',
                'gst_rate' => $order['gst_rate'],
                'gst_amount' => $order['gst_amount'],
                'payable_amount' => $order['payable_amount'],
            ]);

            $orderId = (int) $this->conn->lastInsertId();

            // INSERT ORDER ITEMS (Job Name is stored per item)
            $itemStmt = $this->conn->prepare(
                "INSERT INTO order_items (
                    order_id,
                    product_id,
                    product_name,
                    job_name,
                    printing_side,
                    quantity,
                    unit_price,
                    product_amount
                ) VALUES (
                    :order_id,
                    :product_id,
                    :product_name,
                    :job_name,
                    :printing_side,
                    :quantity,
                    :unit_price,
                    :product_amount
                )"
            );

            foreach ($items as $item) {

                $itemStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'job_name' => $item['job_name'] ?? '',
                    'printing_side' => $item['printing_side'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'product_amount' => $item['product_amount']
                ]);
            }

            // INSERT ADDITIONAL WORK
            $workStmt = $this->conn->prepare(
                "INSERT INTO order_additional_work (
                    order_id,
                    service_type,
                    option_name,
                    service_side,
                    quantity,
                    unit_price,
                    amount
                ) VALUES (
                    :order_id,
                    :service_type,
                    :option_name,
                    :service_side,
                    :quantity,
                    :unit_price,
                    :amount
                )"
            );

            foreach ($additionalWork as $work) {

                $workStmt->execute([
                    'order_id' => $orderId,
                    'service_type' => $work['service_type'],
                    'option_name' => $work['option_name'],
                    'service_side' => $work['service_side'],
                    'quantity' => $work['quantity'],
                    'unit_price' => $work['unit_price'],
                    'amount' => $work['amount']
                ]);
            }

            $this->conn->commit();

            return $orderId;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }

    // Get all orders

    // Get all orders with search support
    public function getAll($search = '')
    {
        $sql = "
        SELECT
            o.*,
            c.customer_name,
            c.company_name,
            c.mobile_number,

            (
                SELECT GROUP_CONCAT(
                    oi.product_name
                    ORDER BY oi.id ASC
                    SEPARATOR '\n'
                )
                FROM order_items oi
                WHERE oi.order_id = o.id
            ) AS product_names

        FROM orders o

        INNER JOIN customers c
            ON c.id = o.customer_id
    ";

        $params = [];

        if ($search !== '') {
            $sql .= "
            WHERE
                o.order_number LIKE :order_number
                OR c.customer_name LIKE :customer_name
                OR COALESCE(c.company_name, '') LIKE :company_name
                OR c.mobile_number LIKE :mobile_number

                OR EXISTS (
                    SELECT 1
                    FROM order_items oi_search
                    WHERE oi_search.order_id = o.id
                    AND (
                        oi_search.job_name LIKE :job_name
                        OR oi_search.product_name LIKE :product_name
                    )
                )
        ";

            $searchValue = "%{$search}%";

            $params = [
                'order_number' => $searchValue,
                'customer_name' => $searchValue,
                'company_name' => $searchValue,
                'mobile_number' => $searchValue,
                'job_name' => $searchValue,
                'product_name' => $searchValue
            ];
        }

        $sql .= " ORDER BY o.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Get individual order
    public function getById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT
                o.*,
                c.customer_name,
                c.company_name,
                c.mobile_number,
                c.address,
                c.city,
                c.gst_number
             FROM orders o
             INNER JOIN customers c
                ON c.id = o.customer_id
             WHERE o.id = :id"
        );

        $stmt->execute(['id' => $id]);

        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null;
        }

        $stmt = $this->conn->prepare(
            "SELECT * FROM order_items
             WHERE order_id = :id"
        );

        $stmt->execute(['id' => $id]);

        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->conn->prepare(
            "SELECT * FROM order_additional_work
             WHERE order_id = :id"
        );

        $stmt->execute(['id' => $id]);

        $order['additional_work'] =
            $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $order;
    }
}
