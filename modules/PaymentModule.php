<?php

class PaymentModule
{
    private PaymentOps $paymentOps;

    public function __construct(PaymentOps $paymentOps)
    {
        $this->paymentOps = $paymentOps;
    }

    // ==========================================
    // VALIDATE NEW PAYMENT
    // ==========================================


    public function validatePayment(array $input): array
    {
        $errors = [];

        // ORDER VALIDATION
        $orderId = filter_var(
            $input['order_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$orderId || $orderId <= 0) {
            $errors['order_id'] = 'Please select a valid order.';
        }

        // PAYMENT DATE
        $paymentDate = trim($input['payment_date'] ?? '');

        $date = DateTime::createFromFormat('!Y-m-d', $paymentDate);

        if (!$date || $date->format('Y-m-d') !== $paymentDate) {
            $errors['payment_date'] = 'Please enter a valid payment date.';
        }

        // PAYMENT MODE
        $paymentMode = trim($input['payment_mode'] ?? '');

        if ($paymentMode === '') {
            $errors['payment_mode'] = 'Please select a payment mode.';
        } elseif (strlen($paymentMode) > 50) {
            $errors['payment_mode'] = 'Invalid payment mode.';
        }

        // PAYMENT AMOUNT
        $amountPaidInput = $input['amount_paid'] ?? '';

        if (
            !is_numeric($amountPaidInput) ||
            (float) $amountPaidInput <= 0
        ) {
            $errors['amount_paid'] =
                'Payment amount must be greater than zero.';
        }

        $amountPaid = round((float) $amountPaidInput, 2);

        // REMARKS
        $remarks = trim($input['remarks'] ?? '');

        if (strlen($remarks) > 5000) {
            $errors['remarks'] =
                'Remarks cannot exceed 5000 characters.';
        }

        if (!empty($errors)) {
            return [
                'errors' => $errors,
                'data' => []
            ];
        }

        // GET SELECTED ORDER
        $selectedOrder = null;

        foreach ($this->paymentOps->getAvailableOrders() as $order) {
            if ((int) $order['id'] === $orderId) {
                $selectedOrder = $order;
                break;
            }
        }

        if (!$selectedOrder) {
            return [
                'errors' => [
                    'order_id' =>
                        'Selected order does not exist or is already fully paid.'
                ],
                'data' => []
            ];
        }

        // READ ORDER-LEVEL GST DETAILS
        // GST is already calculated and saved during order creation.
        // Do not calculate GST again during payment.

        $gstStatus = $selectedOrder['gst_status'] ?? 'No';
        $gstRate = (float) ($selectedOrder['gst_rate'] ?? 0);
        $gstAmount = (float) ($selectedOrder['gst_amount'] ?? 0);

        $orderAmount = (float) $selectedOrder['total_amount'];

        $payableAmount = (float) $selectedOrder['payable_amount'];

        $totalPaid = (float) $selectedOrder['total_paid'];

        // OUTSTANDING BALANCE
        $pending = round(
            $payableAmount - $totalPaid,
            2
        );

        if ($pending <= 0.009) {
            return [
                'errors' => [
                    'order_id' => 'This order is already fully paid.'
                ],
                'data' => []
            ];
        }

        if ($amountPaid > $pending + 0.009) {
            return [
                'errors' => [
                    'amount_paid' =>
                        'Payment cannot exceed the outstanding balance of ₹' .
                        number_format(max(0, $pending), 2)
                ],
                'data' => []
            ];
        }

        // FINAL PAYMENT DATA
        $data = [
            'payment_number' =>
                $this->paymentOps->generatePaymentNumber(),

            'order_id' => $orderId,
            'payment_date' => $paymentDate,
            'payment_mode' => $paymentMode,
            'amount_paid' => $amountPaid,

            // Retain existing payment table compatibility fields.
            'gst_status' => $gstStatus,
            'gst_rate' => $gstRate,
            'gst_amount' => $gstAmount,

            'payable_amount' => $payableAmount,
            'remarks' => $remarks
        ];

        return [
            'errors' => [],
            'data' => $data
        ];
    }



    // ==========================================
    // VALIDATE EDIT PAYMENT
    // ==========================================

    public function validateEdit(int $id, array $input): array
    {
        $errors = [];

        $payment = $this->paymentOps->getPaymentById($id);

        if (!$payment) {
            return [
                'errors' => [
                    'payment' => 'Payment not found.'
                ],
                'data' => []
            ];
        }

        $paymentDate = trim($input['payment_date'] ?? '');

        $date = DateTime::createFromFormat('!Y-m-d', $paymentDate);

        if (!$date || $date->format('Y-m-d') !== $paymentDate) {
            $errors['payment_date'] =
                'Please enter a valid payment date.';
        }

        $paymentMode = trim($input['payment_mode'] ?? '');

        if ($paymentMode === '') {
            $errors['payment_mode'] =
                'Please select a payment mode.';
        } elseif (strlen($paymentMode) > 50) {
            $errors['payment_mode'] = 'Invalid payment mode.';
        }

        $amountPaidInput = $input['amount_paid'] ?? '';

        if (!is_numeric($amountPaidInput) || (float) $amountPaidInput <= 0) {
            $errors['amount_paid'] =
                'Payment amount must be greater than zero.';
        }

        $amountPaid = round((float) $amountPaidInput, 2);

        $order = $this->paymentOps->getOrderDetails(
            (int) $payment['order_id']
        );

        if (!$order) {
            $errors['order'] = 'Associated order not found.';
        } else {
            $otherPayments =
                (float) $order['total_paid'] -
                (float) $payment['amount_paid'];

            $availableBalance = round(
                (float) $payment['payable_amount'] - $otherPayments,
                2
            );

            if (
                is_numeric($amountPaidInput) &&
                $amountPaid > $availableBalance + 0.009
            ) {
                $errors['amount_paid'] =
                    'Payment cannot exceed the available balance of ₹' .
                    number_format($availableBalance, 2);
            }
        }

        $remarks = trim($input['remarks'] ?? '');

        if (strlen($remarks) > 5000) {
            $errors['remarks'] =
                'Remarks cannot exceed 5000 characters.';
        }

        $data = [];

        if (empty($errors)) {
            $data = [
                'payment_date' => $paymentDate,
                'payment_mode' => $paymentMode,
                'amount_paid' => $amountPaid,
                'remarks' => $remarks
            ];
        }

        return [
            'errors' => $errors,
            'data' => $data
        ];
    }
}
