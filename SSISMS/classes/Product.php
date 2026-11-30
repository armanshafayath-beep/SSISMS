<?php

class Product
{
    private $conn;
    private $table = "products";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Add a new product
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . "
                  (category_id, product_name, purchase_price,
                   selling_price, quantity, low_stock_limit, created_at)
                  VALUES
                  (:category_id, :product_name, :purchase_price,
                   :selling_price, :quantity, :low_stock_limit,
                   CURRENT_TIMESTAMP)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(":category_id", $data["category_id"], PDO::PARAM_INT);
        $stmt->bindValue(":product_name", $data["product_name"]);
        $stmt->bindValue(":purchase_price", $data["purchase_price"]);
        $stmt->bindValue(":selling_price", $data["selling_price"]);
        $stmt->bindValue(":quantity", $data["quantity"], PDO::PARAM_INT);
        $stmt->bindValue(":low_stock_limit", $data["low_stock_limit"], PDO::PARAM_INT);

        return $stmt->execute();
    }

    // Get all products with search and category filter
    public function getAll($search = "", $categoryId = "")
    {
        $query = "SELECT p.*, c.category_name
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.product_name LIKE :search";

        if ($categoryId !== "") {
            $query .= " AND p.category_id = :category_id";
        }

        $query .= " ORDER BY p.id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":search", "%" . $search . "%");

        if ($categoryId !== "") {
            $stmt->bindValue(":category_id", $categoryId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get one product
    public function getById($id)
    {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Update product
    public function update($id, $data)
    {
        $query = "UPDATE " . $this->table . "
                  SET category_id = :category_id,
                      product_name = :product_name,
                      purchase_price = :purchase_price,
                      selling_price = :selling_price,
                      quantity = :quantity,
                      low_stock_limit = :low_stock_limit
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindValue(":category_id", $data["category_id"], PDO::PARAM_INT);
        $stmt->bindValue(":product_name", $data["product_name"]);
        $stmt->bindValue(":purchase_price", $data["purchase_price"]);
        $stmt->bindValue(":selling_price", $data["selling_price"]);
        $stmt->bindValue(":quantity", $data["quantity"], PDO::PARAM_INT);
        $stmt->bindValue(":low_stock_limit", $data["low_stock_limit"], PDO::PARAM_INT);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    // Delete product
    public function delete($id)
    {
        $query = "DELETE FROM " . $this->table . "
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    // Count products for pagination
    public function countAll($search = "", $categoryId = "")
    {
        $query = "SELECT COUNT(*) FROM " . $this->table . "
                  WHERE product_name LIKE :search";

        if ($categoryId !== "") {
            $query .= " AND category_id = :category_id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":search", "%" . $search . "%");

        if ($categoryId !== "") {
            $stmt->bindValue(":category_id", $categoryId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    // Get product list for pagination
    public function getPaginated($search, $categoryId, $limit, $offset)
    {
        $query = "SELECT p.*, c.category_name
                  FROM " . $this->table . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE p.product_name LIKE :search";

        if ($categoryId !== "") {
            $query .= " AND p.category_id = :category_id";
        }

        $query .= " ORDER BY p.id DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":search", "%" . $search . "%");

        if ($categoryId !== "") {
            $stmt->bindValue(":category_id", $categoryId, PDO::PARAM_INT);
        }

        $stmt->bindValue(":limit", (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(":offset", (int) $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
