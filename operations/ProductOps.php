<?php

class ProductOps
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    // Get products with search
    public function getAll($search = '')
    {
        $sql = "SELECT * FROM products";
        $params = [];

        if ($search !== '') {
            $sql .= " WHERE product_name LIKE :search";
            $params['search'] = "%{$search}%";
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Get single product
    public function getById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM products WHERE id = :id"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    // Add product
    public function create($data)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO products (product_name, price)
             VALUES (:product_name, :price)"
        );

        $stmt->execute($data);

        return (int) $this->conn->lastInsertId();
    }

    // Edit product
    public function update($id, $data)
    {
        $stmt = $this->conn->prepare(
            "UPDATE products
             SET product_name = :product_name,
                 price = :price
             WHERE id = :id"
        );

        $data['id'] = $id;

        return $stmt->execute($data);
    }

    // Count products
    public function getTotal()
    {
        return (int) $this->conn->query(
            "SELECT COUNT(*) FROM products"
        )->fetchColumn();
    }


    // Get all pricing settings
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

    // Update individual pricing setting
    public function updatePricingSetting($key, $price)
    {
        $allowedKeys = [
            'half_cutting',
            'lamination_glossy',
            'lamination_matte',
            'lamination_velvet',
            'creasing_option_1',
            'creasing_option_2'
        ];

        if (!in_array($key, $allowedKeys, true)) {
            throw new InvalidArgumentException(
                'Invalid pricing setting.'
            );
        }

        $stmt = $this->conn->prepare(
            "UPDATE pricing_settings
             SET setting_value = :price
             WHERE setting_key = :setting_key"
        );

        return $stmt->execute([
            'price' => $price,
            'setting_key' => $key
        ]);
    }

}
