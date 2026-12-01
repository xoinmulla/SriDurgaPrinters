<?php

class OrderBillOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Fetch one order and its bill data. The invoice number/date are assigned
     * once and then reused on every reprint.
     */
    public function getOrderForBill(int $orderId): ?array
    {
        $this->conn->beginTransaction();

        try {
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
                 INNER JOIN customers c ON c.id = o.customer_id
                 WHERE o.id = :id
                 FOR UPDATE"
            );
            $stmt->execute(['id' => $orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $this->conn->commit();
                return null;
            }

            $isGst = (int) ($order['gst_status'] ?? 0) === 1;
            $gstType = (string) ($order['gst_type'] ?? 'none');

            // Do not guess the tax treatment for historical GST orders.
            if ($isGst && !in_array($gstType, ['intra', 'inter'], true)) {
                throw new DomainException(
                    'This older GST order does not have a saved GST type. ' .
                    'Confirm whether it is intra-state (SGST + CGST) or inter-state (IGST) ' .
                    'before generating its tax invoice.'
                );
            }

            $invoiceNumber = trim((string) ($order['invoice_number'] ?? ''));
            $invoiceDate = trim((string) ($order['invoice_date'] ?? ''));

            if ($invoiceNumber === '') {
                $prefix = $isGst ? 'GST-' : 'CB-';
                $invoiceNumber = $prefix . $order['order_number'];
                $invoiceDate = date('Y-m-d');

                $update = $this->conn->prepare(
                    "UPDATE orders
                     SET invoice_number = :invoice_number,
                         invoice_date = :invoice_date
                     WHERE id = :id
                       AND (invoice_number IS NULL OR invoice_number = '')"
                );
                $update->execute([
                    'invoice_number' => $invoiceNumber,
                    'invoice_date' => $invoiceDate,
                    'id' => $orderId
                ]);

                // Re-read in case a concurrent request assigned the invoice first.
                $read = $this->conn->prepare(
                    "SELECT invoice_number, invoice_date
                     FROM orders
                     WHERE id = :id"
                );
                $read->execute(['id' => $orderId]);
                $savedInvoice = $read->fetch(PDO::FETCH_ASSOC);
                $invoiceNumber = (string) $savedInvoice['invoice_number'];
                $invoiceDate = (string) $savedInvoice['invoice_date'];
            } elseif ($invoiceDate === '') {
                $invoiceDate = date('Y-m-d');
                $update = $this->conn->prepare(
                    "UPDATE orders SET invoice_date = :invoice_date WHERE id = :id"
                );
                $update->execute([
                    'invoice_date' => $invoiceDate,
                    'id' => $orderId
                ]);
            }

            $this->conn->commit();

            $order['invoice_number'] = $invoiceNumber;
            $order['invoice_date'] = $invoiceDate;

            $itemsStmt = $this->conn->prepare(
                "SELECT product_name, printing_side, quantity, unit_price, product_amount
                 FROM order_items
                 WHERE order_id = :id
                 ORDER BY id ASC"
            );
            $itemsStmt->execute(['id' => $orderId]);
            $order['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            $workStmt = $this->conn->prepare(
                "SELECT service_type, option_name, service_side, quantity, unit_price, amount
                 FROM order_additional_work
                 WHERE order_id = :id
                 ORDER BY id ASC"
            );
            $workStmt->execute(['id' => $orderId]);
            $order['additional_work'] = $workStmt->fetchAll(PDO::FETCH_ASSOC);

            $paymentStmt = $this->conn->prepare(
                "SELECT COALESCE(SUM(amount_paid), 0)
                 FROM payments
                 WHERE order_id = :id"
            );
            $paymentStmt->execute(['id' => $orderId]);
            $order['total_paid'] = (float) $paymentStmt->fetchColumn();

            $order['total_amount'] = (float) ($order['total_amount'] ?? 0);
            $order['gst_amount'] = (float) ($order['gst_amount'] ?? 0);
            $order['payable_amount'] = (float) (
                ($order['payable_amount'] ?? 0) > 0
                ? $order['payable_amount']
                : $order['total_amount'] + $order['gst_amount']
            );
            $order['pending_amount'] = max(
                0,
                $order['payable_amount'] - $order['total_paid']
            );

            return $order;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}
