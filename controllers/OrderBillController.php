<?php

class OrderBillController extends Controller
{
    private OrderBillOps $billOps;

    public function __construct()
    {
        $database = new Database();
        $this->billOps = new OrderBillOps($database->connect());
    }

    public function generate(): void
    {
        $orderId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$orderId || $orderId < 1) {
            http_response_code(400);
            exit('Invalid order ID.');
        }

        try {
            $order = $this->billOps->getOrderForBill((int) $orderId);

            if (!$order) {
                http_response_code(404);
                exit('Order not found.');
            }

            $isGst = (int) ($order['gst_status'] ?? 0) === 1;
            $billType = $isGst ? 'gst' : 'cash';

            $rows = [];

            foreach ($order['items'] as $item) {
                $description = (string) $item['product_name'];
                if (!empty($item['printing_side'])) {
                    $description .= ' (' . $item['printing_side'] . ')';
                }

                $rows[] = [
                    'description' => $description,
                    'quantity' => (string) (int) $item['quantity'],
                    'rate' => (float) $item['unit_price'],
                    'amount' => (float) $item['product_amount']
                ];
            }

            foreach ($order['additional_work'] as $work) {
                $description = (string) (
                    $work['option_name'] ?: $work['service_type']
                );
                if (!empty($work['service_side'])) {
                    $description .= ' (' . $work['service_side'] . ')';
                }

                $rows[] = [
                    'description' => $description,
                    'quantity' => $work['quantity'] === null
                        ? ''
                        : (string) (int) $work['quantity'],
                    'rate' => (float) $work['unit_price'],
                    'amount' => (float) $work['amount']
                ];
            }

            $totals = [
                'subtotal' => (float) $order['total_amount'],
                'gst' => (float) $order['gst_amount'],
                'grand' => (float) $order['payable_amount'],
                'paid' => (float) $order['total_paid'],
                'pending' => (float) $order['pending_amount'],
                'gst_type' => (string) ($order['gst_type'] ?? 'none')
            ];

            require_once dirname(__DIR__) . '/libraries/OrderBillPDF.php';

            $pdf = new OrderBillPDF($billType);
            $pdf->generateBill($order, $rows, $totals);

            $filename = preg_replace(
                '/[^A-Za-z0-9_-]/',
                '-',
                (string) $order['invoice_number']
            ) . '.pdf';

            $pdf->Output('I', $filename);
            exit;
        } catch (DomainException $e) {
            http_response_code(409);
            echo '<!doctype html><html><head><meta charset="utf-8"><title>Bill unavailable</title></head>';
            echo '<body style="font-family:Arial,sans-serif;padding:32px;line-height:1.6">';
            echo '<h2>GST invoice cannot be generated yet</h2>';
            echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
            echo '<p><a href="' . htmlspecialchars(BASE_URL . '/orders/view?id=' . (int) $orderId, ENT_QUOTES, 'UTF-8') . '">Return to order</a></p>';
            echo '</body></html>';
            exit;
        } catch (Throwable $e) {
            error_log('Order bill generation error: ' . $e->getMessage());
            http_response_code(500);
            exit('Unable to generate this bill. Check the PHP error log for details.');
        }
    }
}
