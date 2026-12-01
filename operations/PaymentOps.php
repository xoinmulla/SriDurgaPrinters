<?php

class PaymentOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    // ======================================
    // GET ALL PAYMENTS
    // ======================================


    // ======================================
    // GET ALL PAYMENTS
    // ======================================

    public function getAllPayments(
        string $search = '',
        string $status = ''
    ): array {

        $sql = "
            SELECT
                p.*,
                o.order_number,
                o.total_amount AS order_amount,
                c.customer_name,
                c.company_name,
                c.mobile_number,
                COALESCE(order_items.product_names, '') AS product_names,
                COALESCE(order_items.job_names, '') AS job_names,

                COALESCE(
                    (
                        SELECT SUM(px.amount_paid)
                        FROM payments px
                        WHERE px.order_id = p.order_id
                    ), 0
                ) AS total_paid

            FROM payments p

            INNER JOIN orders o
                ON o.id = p.order_id

            INNER JOIN customers c
                ON c.id = o.customer_id

            LEFT JOIN (
                SELECT
                    order_id,
                    GROUP_CONCAT(
                        DISTINCT product_name
                        ORDER BY product_name
                        SEPARATOR ', '
                    ) AS product_names,
                    GROUP_CONCAT(
                        DISTINCT NULLIF(TRIM(job_name), '')
                        ORDER BY job_name
                        SEPARATOR ', '
                    ) AS job_names
                FROM order_items
                GROUP BY order_id
            ) AS order_items
                ON order_items.order_id = o.id

            WHERE 1=1
        ";

        $params = [];

        // SEARCH FILTER
        if ($search !== '') {

            $sql .= "
                AND (
                    p.payment_number LIKE :search1
                    OR o.order_number LIKE :search2
                    OR c.customer_name LIKE :search3
                    OR c.company_name LIKE :search4
                    OR c.mobile_number LIKE :search5
                )
            ";

            $keyword = '%' . $search . '%';

            $params['search1'] = $keyword;
            $params['search2'] = $keyword;
            $params['search3'] = $keyword;
            $params['search4'] = $keyword;
            $params['search5'] = $keyword;
        }

        $sql .= "
            ORDER BY p.payment_date DESC, p.id DESC
        ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute($params);

        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // STATUS FILTER
        return array_values(array_filter(
            $payments,
            function ($payment) use ($status) {

                $pending = max(
                    0,
                    (float) $payment['payable_amount'] -
                    (float) $payment['total_paid']
                );

                if ($status === 'Paid') {
                    return $pending <= 0.009;
                }

                if ($status === 'Partially Paid') {
                    return $pending > 0.009 &&
                        (float) $payment['total_paid'] > 0;
                }

                if ($status === 'Pending') {
                    return (float) $payment['total_paid'] <= 0.009;
                }

                return true;
            }
        ));
    }



    // ======================================
    // GET AVAILABLE ORDERS
    // ======================================



    public function getAvailableOrders(): array
    {
        $sql = "
        SELECT
            o.id,
            o.order_number,
            o.customer_id,
            o.order_date,
            o.total_amount,
            o.gst_status,
            o.gst_rate,
            o.gst_amount,
            o.payable_amount,

            c.customer_name,
            c.company_name,
            c.mobile_number,

            COALESCE(
                (
                    SELECT SUM(p.amount_paid)
                    FROM payments p
                    WHERE p.order_id = o.id
                ), 0
            ) AS total_paid

        FROM orders o

        INNER JOIN customers c
            ON c.id = o.customer_id

        ORDER BY o.id DESC
    ";

        $stmt = $this->conn->query($sql);

        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_values(array_filter(
            $orders,
            fn($order) =>
                (float) $order['payable_amount'] -
                (float) $order['total_paid'] > 0.009
        ));
    }




    // ======================================
    // GET ORDER DETAILS
    // ======================================

    public function getOrderDetails(int $orderId): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                o.*,
                c.customer_name,
                c.company_name,
                c.mobile_number,
                c.address,
                c.city,
                c.gst_number,

                COALESCE(
                    (
                        SELECT SUM(p.amount_paid)
                        FROM payments p
                        WHERE p.order_id = o.id
                    ), 0
                ) AS total_paid

            FROM orders o

            INNER JOIN customers c
                ON c.id = o.customer_id

            WHERE o.id = :id
        ");

        $stmt->execute(['id' => $orderId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }


    // ======================================
    // GET PAYMENT BY ID
    // ======================================

    public function getPaymentById(int $id): ?array
    {
        $stmt = $this->conn->prepare("
            SELECT
                p.*,
                o.order_number,
                o.total_amount AS order_amount,
                c.customer_name,
                c.company_name,
                c.mobile_number,
                c.address,
                c.city

            FROM payments p

            INNER JOIN orders o
                ON o.id = p.order_id

            INNER JOIN customers c
                ON c.id = o.customer_id

            WHERE p.id = :id
        ");

        $stmt->execute(['id' => $id]);

        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        return $payment ?: null;
    }


    // ======================================
    // PAYMENT HISTORY
    // ======================================

    public function getOrderPaymentHistory(int $orderId): array
    {
        $stmt = $this->conn->prepare("
            SELECT *
            FROM payments
            WHERE order_id = :order_id
            ORDER BY payment_date DESC, id DESC
        ");

        $stmt->execute(['order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // ======================================
    // PAYMENT AUDIT HISTORY
    // ======================================

    public function getPaymentAudit(int $paymentId): array
    {
        $stmt = $this->conn->prepare("
            SELECT *
            FROM payment_audit
            WHERE payment_id = :payment_id
            ORDER BY changed_at DESC, id DESC
        ");

        $stmt->execute(['payment_id' => $paymentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // ======================================
    // GST SETTINGS
    // ======================================

    public function getGSTSettings(): array
    {
        $stmt = $this->conn->query("
            SELECT setting_key, setting_value
            FROM payment_settings
        ");

        $settings = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return [
            'gst_rate' => (float) ($settings['gst_rate'] ?? 0),
            'gst_calculation' =>
                $settings['gst_calculation'] ?? 'exclusive'
        ];
    }


    // ======================================
    // GENERATE PAYMENT NUMBER
    // ======================================

    public function generatePaymentNumber(): string
    {
        return 'PAY-' . date('YmdHis') . '-' .
            strtoupper(bin2hex(random_bytes(2)));
    }


    // ======================================
    // CREATE PAYMENT
    // ======================================


    public function createPayment(array $data): int
    {
        $this->conn->beginTransaction();

        try {

            // LOCK ORDER TO PREVENT SIMULTANEOUS PAYMENT UPDATES
            $orderStmt = $this->conn->prepare("
            SELECT id
            FROM orders
            WHERE id = :id
            FOR UPDATE
        ");

            $orderStmt->execute([
                'id' => $data['order_id']
            ]);

            if (!$orderStmt->fetch()) {
                throw new RuntimeException('Order not found.');
            }

            // GET LATEST ORDER DETAILS FROM DATABASE
            $summary = $this->getOrderDetails(
                (int) $data['order_id']
            );

            if (!$summary) {
                throw new RuntimeException('Order details not found.');
            }

            // USE DATABASE VALUES AS AUTHORITATIVE
            $paid = (float) $summary['total_paid'];

            $payableAmount = (float) $summary['payable_amount'];

            $pending = round(
                $payableAmount - $paid,
                2
            );

            // VALIDATE PAYMENT AMOUNT AGAINST CURRENT BALANCE
            if (
                !isset($data['amount_paid']) ||
                !is_numeric($data['amount_paid']) ||
                (float) $data['amount_paid'] <= 0
            ) {
                throw new RuntimeException('Invalid payment amount.');
            }

            if ((float) $data['amount_paid'] > $pending + 0.009) {
                throw new RuntimeException(
                    'Payment exceeds the outstanding balance.'
                );
            }

            // USE THE ORDER'S SAVED GST DETAILS
            $data['gst_status'] = $summary['gst_status'] ?? 'No';
            $data['gst_rate'] = (float) ($summary['gst_rate'] ?? 0);
            $data['gst_amount'] = (float) ($summary['gst_amount'] ?? 0);

            // NEVER RECALCULATE GST DURING PAYMENT
            $data['payable_amount'] = $payableAmount;

            // INSERT PAYMENT
            $stmt = $this->conn->prepare("
            INSERT INTO payments (
                payment_number,
                order_id,
                payment_date,
                payment_mode,
                amount_paid,
                gst_status,
                gst_rate,
                gst_amount,
                payable_amount,
                remarks
            ) VALUES (
                :payment_number,
                :order_id,
                :payment_date,
                :payment_mode,
                :amount_paid,
                :gst_status,
                :gst_rate,
                :gst_amount,
                :payable_amount,
                :remarks
            )
        ");

            $stmt->execute([
                'payment_number' => $data['payment_number'],
                'order_id' => $data['order_id'],
                'payment_date' => $data['payment_date'],
                'payment_mode' => $data['payment_mode'],
                'amount_paid' => $data['amount_paid'],
                'gst_status' => $data['gst_status'],
                'gst_rate' => $data['gst_rate'],
                'gst_amount' => $data['gst_amount'],
                'payable_amount' => $data['payable_amount'],
                'remarks' => $data['remarks']
            ]);

            $id = (int) $this->conn->lastInsertId();

            $this->conn->commit();

            return $id;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }



    // ======================================
    // EDIT PAYMENT
    // ======================================

    public function updatePayment(
        int $id,
        array $data
    ): bool {

        $this->conn->beginTransaction();

        try {

            $stmt = $this->conn->prepare("
                SELECT *
                FROM payments
                WHERE id = :id
                FOR UPDATE
            ");

            $stmt->execute(['id' => $id]);

            $old = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$old) {
                throw new RuntimeException('Payment not found.');
            }

            $order = $this->getOrderDetails(
                (int) $old['order_id']
            );

            $otherPaid = (float) $order['total_paid'] -
                (float) $old['amount_paid'];

            $pending = round(
                (float) $old['payable_amount'] - $otherPaid,
                2
            );

            if ($data['amount_paid'] > $pending + 0.009) {
                throw new RuntimeException(
                    'Payment exceeds the outstanding balance.'
                );
            }

            // Preserve the previous transaction values.
            $audit = $this->conn->prepare("
                INSERT INTO payment_audit (
                    payment_id,
                    old_amount,
                    new_amount,
                    old_payment_mode,
                    new_payment_mode,
                    old_payment_date,
                    new_payment_date
                ) VALUES (
                    :payment_id,
                    :old_amount,
                    :new_amount,
                    :old_mode,
                    :new_mode,
                    :old_date,
                    :new_date
                )
            ");

            $audit->execute([
                'payment_id' => $id,
                'old_amount' => $old['amount_paid'],
                'new_amount' => $data['amount_paid'],
                'old_mode' => $old['payment_mode'],
                'new_mode' => $data['payment_mode'],
                'old_date' => $old['payment_date'],
                'new_date' => $data['payment_date']
            ]);

            $update = $this->conn->prepare("
                UPDATE payments SET
                    payment_date = :payment_date,
                    payment_mode = :payment_mode,
                    amount_paid = :amount_paid,
                    remarks = :remarks
                WHERE id = :id
            ");

            $update->execute([
                'payment_date' => $data['payment_date'],
                'payment_mode' => $data['payment_mode'],
                'amount_paid' => $data['amount_paid'],
                'remarks' => $data['remarks'],
                'id' => $id
            ]);

            $this->conn->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }


    // ======================================
    // PAYMENT SUMMARY
    // ======================================


    public function getPaymentSummary(): array
    {
        // TOTAL PAYMENT RECEIVED
        $stmt = $this->conn->query("
        SELECT
            COALESCE(SUM(amount_paid), 0) AS total_received,
            COUNT(*) AS total_transactions
        FROM payments
    ");

        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        // TOTAL OUTSTANDING BALANCE
        // Use the payable amount saved in the orders table.
        $pendingStmt = $this->conn->query("
        SELECT COALESCE(SUM(balance), 0)
        FROM (
            SELECT
                o.id,

                GREATEST(
                    COALESCE(o.payable_amount, o.total_amount)
                    - COALESCE(SUM(p.amount_paid), 0),
                    0
                ) AS balance

            FROM orders o

            LEFT JOIN payments p
                ON p.order_id = o.id

            GROUP BY
                o.id,
                o.total_amount,
                o.payable_amount

        ) AS order_balances
    ");

        return [
            'total_received' =>
                (float) $summary['total_received'],

            'total_transactions' =>
                (int) $summary['total_transactions'],

            'total_outstanding' =>
                (float) $pendingStmt->fetchColumn()
        ];
    }

}
