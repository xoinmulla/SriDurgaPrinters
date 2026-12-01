<?php

class CustomerBillOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function getCustomerOrders(int $customerId): array
    {
        $stmt = $this->conn->prepare("\n            SELECT\n                o.*,\n                COALESCE(o.payable_amount, o.total_amount + COALESCE(o.gst_amount, 0)) AS bill_payable_amount,\n                COALESCE((\n                    SELECT SUM(p.amount_paid)\n                    FROM payments p\n                    WHERE p.order_id = o.id\n                ), 0) AS total_paid\n            FROM orders o\n            WHERE o.customer_id = :customer_id\n            ORDER BY o.order_date ASC, o.id ASC\n        ");
        $stmt->execute(['customer_id' => $customerId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($orders as &$order) {
            $itemStmt = $this->conn->prepare("\n                SELECT product_name, job_name, printing_side, quantity, unit_price, product_amount\n                FROM order_items\n                WHERE order_id = :order_id\n                ORDER BY id ASC\n            ");
            $itemStmt->execute(['order_id' => $order['id']]);
            $order['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            $workStmt = $this->conn->prepare("\n                SELECT service_type, option_name, service_side, quantity, unit_price, amount\n                FROM order_additional_work\n                WHERE order_id = :order_id\n                ORDER BY id ASC\n            ");
            $workStmt->execute(['order_id' => $order['id']]);
            $order['additional_work'] = $workStmt->fetchAll(PDO::FETCH_ASSOC);

            $order['total_paid'] = (float) $order['total_paid'];
            $order['bill_payable_amount'] = (float) $order['bill_payable_amount'];
            $order['gst_amount'] = (float) ($order['gst_amount'] ?? 0);
            $order['total_amount'] = (float) ($order['total_amount'] ?? 0);
            $order['pending_amount'] = max(0, $order['bill_payable_amount'] - $order['total_paid']);
        }
        unset($order);

        return $orders;
    }
}
