<?php

class CustomerBillController extends Controller
{
    private CustomerOps $customerOps;
    private CustomerBillOps $billOps;

    public function __construct()
    {
        $database = new Database();
        $pdo = $database->connect();
        $this->customerOps = new CustomerOps($pdo);
        $this->billOps = new CustomerBillOps($pdo);
    }

    public function gst(): void
    {
        $this->generate('gst');
    }

    public function cash(): void
    {
        $this->generate('cash');
    }

    private function generate(string $type): void
    {
        $customerId = filter_var($_GET['customer_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$customerId || $customerId < 1) {
            http_response_code(400);
            exit('Invalid customer.');
        }

        $customer = $this->customerOps->getById($customerId);
        if (!$customer) {
            http_response_code(404);
            exit('Customer not found.');
        }

        $orders = $this->billOps->getCustomerOrders((int) $customerId);
        if (!$orders) {
            http_response_code(404);
            exit('This customer does not have any orders to include in a bill.');
        }

        $rows = [];
        $subtotal = 0.0;
        $gstTotal = 0.0;
        $grandTotal = 0.0;
        $paidTotal = 0.0;
        $pendingTotal = 0.0;
        $hasGstOrder = false;

        foreach ($orders as $order) {
            $subtotal += $order['total_amount'];
            $gstTotal += $order['gst_amount'];
            $grandTotal += $order['bill_payable_amount'];
            $paidTotal += $order['total_paid'];
            $pendingTotal += $order['pending_amount'];
            $hasGstOrder = $hasGstOrder || (int) ($order['gst_status'] ?? 0) === 1;

            $orderLabel = 'Order ' . ($order['order_number'] ?? ('#' . $order['id'])) .
                ' | ' . date('d-m-Y', strtotime($order['order_date']));
            $rows[] = [
                'description' => $orderLabel,
                'quantity' => '',
                'rate' => '',
                'amount' => '',
                'kind' => 'order'
            ];

            foreach ($order['items'] as $item) {
                $description = (string) $item['product_name'];
                if (!empty($item['printing_side'])) {
                    $description .= ' (' . $item['printing_side'] . ')';
                }
                $rows[] = [
                    'description' => $description,
                    'quantity' => (string) (int) $item['quantity'],
                    'rate' => (float) $item['unit_price'],
                    'amount' => (float) $item['product_amount'],
                    'kind' => 'item'
                ];
            }

            foreach ($order['additional_work'] as $work) {
                $description = (string) ($work['option_name'] ?: $work['service_type']);
                if (!empty($work['service_side'])) {
                    $description .= ' (' . $work['service_side'] . ')';
                }
                $rows[] = [
                    'description' => $description,
                    'quantity' => (string) (int) $work['quantity'],
                    'rate' => (float) $work['unit_price'],
                    'amount' => (float) $work['amount'],
                    'kind' => 'item'
                ];
            }
        }

        // Totals come from saved order values. No historical GST is recalculated.
        $totals = [
            'subtotal' => round($subtotal, 2),
            'gst' => round($gstTotal, 2),
            'grand' => round($grandTotal, 2),
            'paid' => round($paidTotal, 2),
            'pending' => round($pendingTotal, 2),
            'has_gst' => $hasGstOrder
        ];

        $library = dirname(__DIR__) . '/libraries/CustomerBillPDF.php';
        require_once $library;

        $pdf = new CustomerBillPDF($type);
        $pdf->generateBill($customer, $rows, $totals);

        $dateToken = date('Ymd');
        $billNumber = ($type === 'gst' ? 'GST-' : 'CB-') . $dateToken . '-C' . str_pad((string) $customerId, 4, '0', STR_PAD_LEFT);
        $pdf->Output('I', $billNumber . '-' . strtoupper($type) . '.pdf');
        exit;
    }
}
