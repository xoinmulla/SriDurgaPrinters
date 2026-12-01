<?php

class ReportOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    // Get customers for the customer-wise report filter
    public function getCustomers(): array
    {
        $stmt = $this->conn->query("
            SELECT id, customer_name, company_name, mobile_number
            FROM customers
            ORDER BY customer_name ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Customer-wise payment report with optional date range
    public function getCustomerPayments(
        int $customerId,
        string $dateFrom = '',
        string $dateTo = '',
        ?int $limit = null,
        int $offset = 0
    ): array {
        $sql = "
            SELECT
                p.id,
                p.payment_number,
                p.payment_date,
                p.payment_mode,
                p.amount_paid,
                o.order_number,
                c.customer_name,
                c.company_name,
                c.mobile_number
            FROM payments p
            INNER JOIN orders o
                ON o.id = p.order_id
            INNER JOIN customers c
                ON c.id = o.customer_id
            WHERE c.id = :customer_id
        ";

        $params = [
            'customer_id' => $customerId
        ];

        if ($dateFrom !== '') {
            $sql .= " AND p.payment_date >= :date_from";
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $sql .= " AND p.payment_date <= :date_to";
            $params['date_to'] = $dateTo;
        }

        $sql .= "
            ORDER BY p.payment_date DESC, p.id DESC
        ";
        if ($limit !== null) {
            $sql .= " LIMIT " . max(1, $limit) . " OFFSET " . max(0, $offset);
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Daily payment report
    public function getDailyPayments(string $date, ?int $limit = null, int $offset = 0): array
    {
        $sql = "
            SELECT
                p.id, p.payment_number, p.payment_date, p.payment_mode, p.amount_paid,
                o.order_number, c.customer_name, c.company_name, c.mobile_number
            FROM payments p
            INNER JOIN orders o ON o.id = p.order_id
            INNER JOIN customers c ON c.id = o.customer_id
            WHERE p.payment_date = :payment_date
            ORDER BY p.id DESC
        ";
        if ($limit !== null) {
            $sql .= " LIMIT " . max(1, $limit) . " OFFSET " . max(0, $offset);
        }
        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            'payment_date' => $date
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Payment mode report summary for the selected optional date range.
    public function getPaymentModeSummary(
        string $dateFrom = '',
        string $dateTo = ''
    ): array {
        $sql = "
            SELECT
                p.payment_mode,
                COUNT(*) AS transaction_count,
                COALESCE(SUM(p.amount_paid), 0) AS total_amount
            FROM payments p
            WHERE 1 = 1
        ";

        $params = [];

        if ($dateFrom !== '') {
            $sql .= " AND p.payment_date >= :date_from";
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $sql .= " AND p.payment_date <= :date_to";
            $params['date_to'] = $dateTo;
        }

        $sql .= "
            GROUP BY p.payment_mode
            ORDER BY p.payment_mode ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Detailed payment transactions filtered by payment mode and optional dates.
    public function getPaymentModePayments(
        string $paymentMode = '',
        string $dateFrom = '',
        string $dateTo = '',
        ?int $limit = null,
        int $offset = 0
    ): array {
        $sql = "
            SELECT
                p.id,
                p.payment_number,
                p.payment_date,
                p.payment_mode,
                p.amount_paid,
                o.order_number,
                c.customer_name,
                c.company_name,
                c.mobile_number
            FROM payments p
            INNER JOIN orders o
                ON o.id = p.order_id
            INNER JOIN customers c
                ON c.id = o.customer_id
            WHERE 1 = 1
        ";

        $params = [];

        if ($paymentMode !== '') {
            $sql .= " AND p.payment_mode = :payment_mode";
            $params['payment_mode'] = $paymentMode;
        }

        if ($dateFrom !== '') {
            $sql .= " AND p.payment_date >= :date_from";
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $sql .= " AND p.payment_date <= :date_to";
            $params['date_to'] = $dateTo;
        }

        $sql .= "
            ORDER BY p.payment_date DESC, p.id DESC
        ";
        if ($limit !== null) {
            $sql .= " LIMIT " . max(1, $limit) . " OFFSET " . max(0, $offset);
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Printing work queue for a selected date.
     * Orders created on/before the report date are shown while their print
     * quantity is still outstanding. A completed row remains visible on the
     * date it was completed, then drops off later dates.
     */
    public function getPrintingReport(string $reportDate, ?int $limit = null, int $offset = 0, string $search = ''): array
    {
        $sql = "
            SELECT
                oi.id AS order_item_id,
                o.id AS order_id,
                o.order_number,
                o.order_date,
                oi.product_name,
                oi.job_name,
                c.company_name,
                c.customer_name,
                oi.quantity,
                oi.printing_side,
                CASE
                    WHEN oi.printing_side = 'Front & Back' THEN oi.quantity * 2
                    ELSE oi.quantity
                END AS prints,
                0 AS printed,
                GREATEST(
                    0,
                    CASE
                        WHEN oi.printing_side = 'Front & Back' THEN oi.quantity * 2
                        ELSE oi.quantity
                    END - COALESCE(total_progress.total_printed, 0)
                ) AS remaining,
                COALESCE(total_progress.total_printed, 0) AS cumulative_printed,
                GREATEST(
                    0,
                    CASE
                        WHEN oi.printing_side = 'Front & Back' THEN oi.quantity * 2
                        ELSE oi.quantity
                    END - COALESCE(total_progress.total_printed, 0)
                ) AS prior_printed
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id
            INNER JOIN customers c ON c.id = o.customer_id
            LEFT JOIN (
                SELECT order_item_id, SUM(printed_quantity) AS total_printed
                FROM printing_report_progress
                WHERE report_date <= :total_date
                GROUP BY order_item_id
            ) total_progress ON total_progress.order_item_id = oi.id
            LEFT JOIN printing_report_progress today_progress
                ON today_progress.order_item_id = oi.id
                AND today_progress.report_date = :today_date
            WHERE o.order_date <= :order_date
              AND oi.printing_side IN ('Front', 'Front & Back')
              AND (
                    CASE
                        WHEN oi.printing_side = 'Front & Back' THEN oi.quantity * 2
                        ELSE oi.quantity
                    END > COALESCE(total_progress.total_printed, 0)
                    OR COALESCE(today_progress.printed_quantity, 0) > 0
              )
        ";

        $search = trim($search);
        $params = [
            'total_date' => $reportDate,
            'today_date' => $reportDate,
            'order_date' => $reportDate
        ];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= "
              AND (
                    oi.product_name LIKE :search_product
                    OR COALESCE(oi.job_name, '') LIKE :search_job
                    OR COALESCE(c.company_name, '') LIKE :search_company
                    OR c.customer_name LIKE :search_customer
                    OR oi.printing_side LIKE :search_side
                    OR DATE_FORMAT(o.order_date, '%d-%m-%Y') LIKE :search_date_dmy
                    OR DATE_FORMAT(o.order_date, '%Y-%m-%d') LIKE :search_date_iso
                    OR DATE_FORMAT(o.order_date, '%d %b %Y') LIKE :search_date_text
              )
            ";
            $params += [
                'search_product' => $like,
                'search_job' => $like,
                'search_company' => $like,
                'search_customer' => $like,
                'search_side' => $like,
                'search_date_dmy' => $like,
                'search_date_iso' => $like,
                'search_date_text' => $like
            ];
        }

        $sql .= " ORDER BY o.order_date DESC, o.id DESC, oi.id DESC";
        if ($limit !== null) {
            $sql .= " LIMIT " . max(1, $limit) . " OFFSET " . max(0, $offset);
        }
        $stmt = $this->conn->prepare($sql);

        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate the amount printed before the selected date for each row.
        foreach ($rows as &$row) {
            $row['quantity'] = (int) $row['quantity'];
            $row['prints'] = (int) $row['prints'];
            $row['printed'] = (int) $row['printed'];
            $row['cumulative_printed'] = (int) $row['cumulative_printed'];
            $row['remaining'] = (int) $row['remaining'];
            $row['prior_printed'] = max(0, $row['cumulative_printed'] - $row['printed']);
            // The input is an additional quantity for this save, not a replacement
            // for the amount already saved today. Limit it to the true remaining balance.
            $row['max_printable_today'] = max(0, $row['remaining']);
        }
        unset($row);

        return $rows;
    }


    /** Aggregate values for the customer-wise report across all matching rows. */
    public function getCustomerPaymentsStats(int $customerId, string $dateFrom = '', string $dateTo = ''): array
    {
        $sql = "SELECT COUNT(*) AS total_rows, COALESCE(SUM(p.amount_paid), 0) AS total_amount
                FROM payments p INNER JOIN orders o ON o.id = p.order_id
                INNER JOIN customers c ON c.id = o.customer_id WHERE c.id = :customer_id";
        $params = ['customer_id' => $customerId];
        if ($dateFrom !== '') {
            $sql .= " AND p.payment_date >= :date_from";
            $params['date_from'] = $dateFrom;
        }
        if ($dateTo !== '') {
            $sql .= " AND p.payment_date <= :date_to";
            $params['date_to'] = $dateTo;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_rows' => 0, 'total_amount' => 0];
    }

    /** Aggregate values for the daily report across all matching rows. */
    public function getDailyPaymentsStats(string $date): array
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total_rows, COALESCE(SUM(amount_paid), 0) AS total_amount FROM payments WHERE payment_date = :payment_date");
        $stmt->execute(['payment_date' => $date]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_rows' => 0, 'total_amount' => 0];
    }

    /** Aggregate values for payment-mode detail rows across all matching rows. */
    public function getPaymentModePaymentsStats(string $paymentMode = '', string $dateFrom = '', string $dateTo = ''): array
    {
        $sql = "SELECT COUNT(*) AS total_rows, COALESCE(SUM(p.amount_paid), 0) AS total_amount FROM payments p WHERE 1 = 1";
        $params = [];
        if ($paymentMode !== '') {
            $sql .= " AND p.payment_mode = :payment_mode";
            $params['payment_mode'] = $paymentMode;
        }
        if ($dateFrom !== '') {
            $sql .= " AND p.payment_date >= :date_from";
            $params['date_from'] = $dateFrom;
        }
        if ($dateTo !== '') {
            $sql .= " AND p.payment_date <= :date_to";
            $params['date_to'] = $dateTo;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_rows' => 0, 'total_amount' => 0];
    }

    /** Aggregate printing queue totals, optionally matching the printing search. */
    public function getPrintingReportStats(string $reportDate, string $search = ''): array
    {
        $sql = "SELECT COUNT(*) AS total_rows,
                       COALESCE(SUM(q.quantity), 0) AS total_quantity,
                       COALESCE(SUM(CASE WHEN q.printing_side = 'Front' THEN q.prints ELSE 0 END), 0) AS total_front,
                       COALESCE(SUM(CASE WHEN q.printing_side = 'Front & Back' THEN q.prints ELSE 0 END), 0) AS total_front_back
                FROM (
                    SELECT oi.quantity, oi.printing_side,
                           oi.product_name, oi.job_name,
                           o.order_date, c.company_name, c.customer_name,
                           CASE WHEN oi.printing_side = 'Front & Back' THEN oi.quantity * 2 ELSE oi.quantity END AS prints,
                           COALESCE(tp.total_printed, 0) AS total_printed,
                           COALESCE(dp.printed_quantity, 0) AS today_printed
                    FROM order_items oi
                    INNER JOIN orders o ON o.id = oi.order_id
                    INNER JOIN customers c ON c.id = o.customer_id
                    LEFT JOIN (
                        SELECT order_item_id, SUM(printed_quantity) AS total_printed
                        FROM printing_report_progress WHERE report_date <= :total_date GROUP BY order_item_id
                    ) tp ON tp.order_item_id = oi.id
                    LEFT JOIN printing_report_progress dp ON dp.order_item_id = oi.id AND dp.report_date = :today_date
                    WHERE o.order_date <= :order_date AND oi.printing_side IN ('Front', 'Front & Back')
                ) q
                WHERE (q.prints > q.total_printed OR q.today_printed > 0)";

        $params = [
            'total_date' => $reportDate,
            'today_date' => $reportDate,
            'order_date' => $reportDate
        ];

        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= " AND (
                q.product_name LIKE :search_product
                OR COALESCE(q.job_name, '') LIKE :search_job
                OR COALESCE(q.company_name, '') LIKE :search_company
                OR q.customer_name LIKE :search_customer
                OR q.printing_side LIKE :search_side
                OR DATE_FORMAT(q.order_date, '%d-%m-%Y') LIKE :search_date_dmy
                OR DATE_FORMAT(q.order_date, '%Y-%m-%d') LIKE :search_date_iso
                OR DATE_FORMAT(q.order_date, '%d %b %Y') LIKE :search_date_text
            )";
            $params += [
                'search_product' => $like,
                'search_job' => $like,
                'search_company' => $like,
                'search_customer' => $like,
                'search_side' => $like,
                'search_date_dmy' => $like,
                'search_date_iso' => $like,
                'search_date_text' => $like
            ];
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_rows' => 0,
            'total_quantity' => 0,
            'total_front' => 0,
            'total_front_back' => 0
        ];
    }

    /**
     * Add newly printed quantities to the selected date.
     * Each submission is an increment; previously saved progress is retained.
     */
    public function savePrintingProgress(string $reportDate, array $printedValues): void
    {
        $this->conn->beginTransaction();

        try {
            // Lock the order item so concurrent submissions cannot exceed its print limit.
            $itemStmt = $this->conn->prepare("
                SELECT oi.quantity, oi.printing_side, o.order_date
                FROM order_items oi
                INNER JOIN orders o ON o.id = oi.order_id
                WHERE oi.id = :item_id
                LIMIT 1
                FOR UPDATE
            ");

            // All progress through the selected date, including today's saved amount.
            $totalStmt = $this->conn->prepare("
                SELECT COALESCE(SUM(printed_quantity), 0)
                FROM printing_report_progress
                WHERE order_item_id = :item_id
                  AND report_date <= :report_date
            ");

            $todayStmt = $this->conn->prepare("
                SELECT printed_quantity
                FROM printing_report_progress
                WHERE order_item_id = :item_id
                  AND report_date = :report_date
                LIMIT 1
            ");

            $saveStmt = $this->conn->prepare("
                INSERT INTO printing_report_progress
                    (order_item_id, report_date, printed_quantity)
                VALUES
                    (:item_id, :report_date, :printed_quantity)
                ON DUPLICATE KEY UPDATE
                    printed_quantity = VALUES(printed_quantity),
                    updated_at = CURRENT_TIMESTAMP
            ");

            foreach ($printedValues as $itemId => $printedValue) {
                $itemId = filter_var($itemId, FILTER_VALIDATE_INT);
                if (!$itemId || $itemId <= 0) {
                    throw new InvalidArgumentException('Invalid order item selected.');
                }

                if (is_array($printedValue) || !preg_match('/^\d+$/', (string) $printedValue)) {
                    throw new InvalidArgumentException('Printed quantity must be a whole number.');
                }

                $additionalPrinted = (int) $printedValue;
                if ($additionalPrinted < 0 || $additionalPrinted > 1000000) {
                    throw new InvalidArgumentException('Printed quantity is outside the allowed range.');
                }

                $itemStmt->execute(['item_id' => $itemId]);
                $item = $itemStmt->fetch(PDO::FETCH_ASSOC);

                if (
                    !$item ||
                    !in_array($item['printing_side'], ['Front', 'Front & Back'], true) ||
                    $item['order_date'] > $reportDate
                ) {
                    throw new InvalidArgumentException('One of the selected printing rows is no longer valid.');
                }

                $prints = (int) $item['quantity'] *
                    ($item['printing_side'] === 'Front & Back' ? 2 : 1);

                $totalStmt->execute([
                    'item_id' => $itemId,
                    'report_date' => $reportDate
                ]);
                $alreadyPrinted = (int) $totalStmt->fetchColumn();

                $remaining = max(0, $prints - $alreadyPrinted);

                if ($additionalPrinted > $remaining) {
                    throw new InvalidArgumentException(
                        'You can print only ' . $remaining .
                        ' more copies for order item #' . $itemId . '.'
                    );
                }

                // A zero input means no new work; do not overwrite saved progress.
                if ($additionalPrinted === 0) {
                    continue;
                }

                $todayStmt->execute([
                    'item_id' => $itemId,
                    'report_date' => $reportDate
                ]);
                $todayAlreadyPrinted = (int) ($todayStmt->fetchColumn() ?: 0);

                // Accumulate today's new quantity instead of replacing the saved value.
                $newTodayTotal = $todayAlreadyPrinted + $additionalPrinted;

                $saveStmt->execute([
                    'item_id' => $itemId,
                    'report_date' => $reportDate,
                    'printed_quantity' => $newTodayTotal
                ]);
            }

            $this->conn->commit();
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if ($e instanceof InvalidArgumentException) {
                throw $e;
            }
            throw $e;
        }
    }

}