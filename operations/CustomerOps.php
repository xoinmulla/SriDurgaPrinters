<?php

class CustomerOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    // Get all customers with optional search and city filter

    // Get all customers with pending balance,
    // optional search and city filter

    // Get customers with pending balance, search,
    // city filter and pagination
    public function getAll(
        $search = '',
        $city = '',
        $limit = 10,
        $offset = 0,
        $pendingOnly = false
    ) {
        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);

        $sql = "
        SELECT
            c.*,

            COALESCE(
                (
                    SELECT SUM(
                        GREATEST(
                            COALESCE(
                                (
                                    SELECT p1.payable_amount
                                    FROM payments p1
                                    WHERE p1.order_id = o.id
                                    ORDER BY p1.id ASC
                                    LIMIT 1
                                ),
                                o.total_amount
                            )
                            -
                            COALESCE(
                                (
                                    SELECT SUM(p2.amount_paid)
                                    FROM payments p2
                                    WHERE p2.order_id = o.id
                                ),
                                0
                            ),
                            0
                        )
                    )
                    FROM orders o
                    WHERE o.customer_id = c.id
                ),
                0
            ) AS pending_balance

        FROM customers c
        WHERE 1=1
    ";

        $params = [];

        // Existing customer search
        if ($search !== '') {

            $sql .= "
            AND (
                c.customer_name LIKE :search1
                OR c.company_name LIKE :search2
                OR c.mobile_number LIKE :search3
            )
        ";

            $keyword = "%{$search}%";

            $params['search1'] = $keyword;
            $params['search2'] = $keyword;
            $params['search3'] = $keyword;
        }

        // Keep existing city-filter compatibility
        if ($city !== '') {
            $sql .= " AND c.city = :city";
            $params['city'] = $city;
        }

        // Show only customers with outstanding balances
        if ($pendingOnly) {
            $sql .= " HAVING pending_balance > 0.009";
        }

        $sql .= "
        ORDER BY c.id DESC
        LIMIT :limit OFFSET :offset
    ";

        $stmt = $this->conn->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get total customer count for pagination
    public function getCount(
        $search = '',
        $city = '',
        $pendingOnly = false
    ) {
        $sql = "
        SELECT COUNT(*)
        FROM (
            SELECT
                c.id,

                COALESCE(
                    (
                        SELECT SUM(
                            GREATEST(
                                COALESCE(
                                    (
                                        SELECT p1.payable_amount
                                        FROM payments p1
                                        WHERE p1.order_id = o.id
                                        ORDER BY p1.id ASC
                                        LIMIT 1
                                    ),
                                    o.total_amount
                                )
                                -
                                COALESCE(
                                    (
                                        SELECT SUM(p2.amount_paid)
                                        FROM payments p2
                                        WHERE p2.order_id = o.id
                                    ),
                                    0
                                ),
                                0
                            )
                        )
                        FROM orders o
                        WHERE o.customer_id = c.id
                    ),
                    0
                ) AS pending_balance

            FROM customers c
            WHERE 1=1
    ";

        $params = [];

        if ($search !== '') {

            $sql .= "
            AND (
                c.customer_name LIKE :search1
                OR c.company_name LIKE :search2
                OR c.mobile_number LIKE :search3
            )
        ";

            $keyword = "%{$search}%";

            $params['search1'] = $keyword;
            $params['search2'] = $keyword;
            $params['search3'] = $keyword;
        }

        if ($city !== '') {
            $sql .= " AND c.city = :city";
            $params['city'] = $city;
        }

        $sql .= "
        ) AS customer_balances
    ";

        if ($pendingOnly) {
            $sql .= " WHERE pending_balance > 0.009";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    // Get customer order and payment summary
    public function getCustomerSummary($customerId)
    {
        $sql = "
        SELECT
            COUNT(o.id) AS total_orders,

            COALESCE(
                SUM(
                    (
                        SELECT COALESCE(SUM(p.amount_paid), 0)
                        FROM payments p
                        WHERE p.order_id = o.id
                    )
                ),
                0
            ) AS total_paid,

            COALESCE(
                SUM(
                    GREATEST(
                        COALESCE(
                            (
                                SELECT p1.payable_amount
                                FROM payments p1
                                WHERE p1.order_id = o.id
                                ORDER BY p1.id ASC
                                LIMIT 1
                            ),
                            o.total_amount
                        )
                        -
                        COALESCE(
                            (
                                SELECT SUM(p2.amount_paid)
                                FROM payments p2
                                WHERE p2.order_id = o.id
                            ),
                            0
                        ),
                        0
                    )
                ),
                0
            ) AS pending_balance

        FROM orders o
        WHERE o.customer_id = :customer_id
    ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            'customer_id' => $customerId
        ]);

        $summary = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_orders' => (int) ($summary['total_orders'] ?? 0),
            'total_paid' => (float) ($summary['total_paid'] ?? 0),
            'pending_balance' => (float) ($summary['pending_balance'] ?? 0)
        ];
    }

    // Get individual customer
    public function getById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM customers WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    // Insert customer
    public function create($data)
    {
        $sql = "INSERT INTO customers (
            customer_name,
            company_name,
            gst_number,
            mobile_number,
            address,
            city,
            email_id
        ) VALUES (
            :customer_name,
            :company_name,
            :gst_number,
            :mobile_number,
            :address,
            :city,
            :email_id
        )";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($data);

        return (int) $this->conn->lastInsertId();
    }

    // Update customer
    public function update($id, $data)
    {
        $sql = "UPDATE customers SET
            customer_name = :customer_name,
            company_name = :company_name,
            gst_number = :gst_number,
            mobile_number = :mobile_number,
            address = :address,
            city = :city,
            email_id = :email_id
            WHERE id = :id";

        $data['id'] = $id;

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($data);
    }

    // Get unique cities for filter
    public function getCities()
    {
        $stmt = $this->conn->query(
            "SELECT DISTINCT city
             FROM customers
             ORDER BY city ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
