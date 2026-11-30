
<?php

class Sale
{
    private $conn;
    private $table = "sales";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getProducts()
    {
        $query = "SELECT id, product_name, selling_price, quantity
                  FROM products
                  WHERE quantity > 0
                  ORDER BY product_name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCustomers()
    {
        $query = "SELECT id, name, phone
                  FROM customers
                  ORDER BY name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createSale(
        $customerId,
        $userId,
        $items,
        $discount,
        $tax,
        $paymentMethod,
        $amountPaid
    ) {
        try {
            if (empty($items)) {
                throw new Exception("Please add at least one product.");
            }

            if ($discount < 0 || $tax < 0) {
                throw new Exception("Discount and tax cannot be negative.");
            }

            if (!in_array($paymentMethod, ["cash", "credit", "partial"], true)) {
                throw new Exception("Please select a valid payment method.");
            }

            $this->conn->beginTransaction();

            $totalAmount = 0;
            $saleItems = [];

            foreach ($items as $item) {
                $productId = (int) ($item["product_id"] ?? 0);
                $quantity = (int) ($item["quantity"] ?? 0);

                if ($productId <= 0 || $quantity <= 0) {
                    throw new Exception("Invalid product or quantity.");
                }

                $stmt = $this->conn->prepare("
                    SELECT id, product_name, selling_price, quantity
                    FROM products
                    WHERE id = :id
                    FOR UPDATE
                ");

                $stmt->bindValue(":id", $productId, PDO::PARAM_INT);
                $stmt->execute();

                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new Exception("Product not found.");
                }

                if ($quantity > (int) $product["quantity"]) {
                    throw new Exception(
                        "Not enough stock for " . $product["product_name"] .
                        ". Available quantity: " . $product["quantity"]
                    );
                }

                $unitPrice = (float) $product["selling_price"];
                $subtotal = round($unitPrice * $quantity, 2);

                $totalAmount += $subtotal;

                $saleItems[] = [
                    "product_id" => $productId,
                    "quantity" => $quantity,
                    "unit_price" => $unitPrice,
                    "subtotal" => $subtotal
                ];
            }

            $totalAmount = round($totalAmount, 2);
            $discount = round((float) $discount, 2);
            $tax = round((float) $tax, 2);

            if ($discount > $totalAmount) {
                throw new Exception("Discount cannot exceed the total amount.");
            }

            $finalAmount = round($totalAmount - $discount + $tax, 2);

            if ($finalAmount <= 0) {
                throw new Exception("Final amount must be greater than zero.");
            }

            // Determine the amount paid at the time of sale.
            $amountPaid = round((float) $amountPaid, 2);

            if ($paymentMethod === "cash") {
                $amountPaid = $finalAmount;
            } elseif ($paymentMethod === "credit") {
                $amountPaid = 0;
            } else {
                if ($amountPaid <= 0 || $amountPaid >= $finalAmount) {
                    throw new Exception(
                        "For partial payment, enter an amount greater than zero and less than the final amount."
                    );
                }
            }

            // Save sale
            $query = "INSERT INTO sales
                      (customer_id, user_id, total_amount, discount, tax,
                       final_amount, sale_date)
                      VALUES
                      (:customer_id, :user_id, :total_amount, :discount,
                       :tax, :final_amount, CURRENT_TIMESTAMP)";

            $stmt = $this->conn->prepare($query);

            if ($customerId === null) {
                $stmt->bindValue(":customer_id", null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue(":customer_id", $customerId, PDO::PARAM_INT);
            }

            $stmt->bindValue(":user_id", $userId, PDO::PARAM_INT);
            $stmt->bindValue(":total_amount", $totalAmount);
            $stmt->bindValue(":discount", $discount);
            $stmt->bindValue(":tax", $tax);
            $stmt->bindValue(":final_amount", $finalAmount);
            $stmt->execute();

            $saleId = (int) $this->conn->lastInsertId();

            // Save sale items and reduce stock
            foreach ($saleItems as $item) {
                $itemQuery = "INSERT INTO sale_items
                              (sale_id, product_id, quantity, unit_price, subtotal)
                              VALUES
                              (:sale_id, :product_id, :quantity, :unit_price, :subtotal)";

                $itemStmt = $this->conn->prepare($itemQuery);

                $itemStmt->bindValue(":sale_id", $saleId, PDO::PARAM_INT);
                $itemStmt->bindValue(":product_id", $item["product_id"], PDO::PARAM_INT);
                $itemStmt->bindValue(":quantity", $item["quantity"], PDO::PARAM_INT);
                $itemStmt->bindValue(":unit_price", $item["unit_price"]);
                $itemStmt->bindValue(":subtotal", $item["subtotal"]);
                $itemStmt->execute();

                $stockStmt = $this->conn->prepare("
                    UPDATE products
                    SET quantity = quantity - :quantity
                    WHERE id = :id
                      AND quantity >= :check_quantity
                ");

                $stockStmt->bindValue(":quantity", $item["quantity"], PDO::PARAM_INT);
                $stockStmt->bindValue(":id", $item["product_id"], PDO::PARAM_INT);
                $stockStmt->bindValue(":check_quantity", $item["quantity"], PDO::PARAM_INT);
                $stockStmt->execute();

                if ($stockStmt->rowCount() !== 1) {
                    throw new Exception("Stock update failed. Please try again.");
                }
            }

            // Record the amount received now.
            // Credit sales have no initial payment record.
            if ($amountPaid > 0) {
                $paymentStmt = $this->conn->prepare("
                    INSERT INTO credit_payments
                    (sale_id, amount_paid, payment_date)
                    VALUES
                    (:sale_id, :amount_paid, CURRENT_TIMESTAMP)
                ");

                $paymentStmt->bindValue(":sale_id", $saleId, PDO::PARAM_INT);
                $paymentStmt->bindValue(":amount_paid", $amountPaid);
                $paymentStmt->execute();
            }

            $this->conn->commit();

            return [
                "success" => true,
                "sale_id" => $saleId,
                "total_amount" => $totalAmount,
                "discount" => $discount,
                "tax" => $tax,
                "final_amount" => $finalAmount,
                "amount_paid" => $amountPaid,
                "amount_due" => round($finalAmount - $amountPaid, 2),
                "payment_method" => $paymentMethod
            ];

        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            if ($e instanceof PDOException) {
                return [
                    "success" => false,
                    "message" => "Sale could not be completed. Please check the database structure and try again."
                ];
            }

            return [
                "success" => false,
                "message" => $e->getMessage()
            ];
        }
    }

    public function getSaleById($saleId)
    {
        $query = "SELECT
                    s.*,
                    c.name AS customer_name,
                    u.name AS staff_name,
                    COALESCE(p.paid_amount, 0) AS amount_paid,
                    (s.final_amount - COALESCE(p.paid_amount, 0)) AS amount_due
                  FROM sales s
                  LEFT JOIN customers c ON s.customer_id = c.id
                  INNER JOIN users u ON s.user_id = u.id
                  LEFT JOIN (
                      SELECT sale_id, SUM(amount_paid) AS paid_amount
                      FROM credit_payments
                      GROUP BY sale_id
                  ) p ON p.sale_id = s.id
                  WHERE s.id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":id", $saleId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getSaleItems($saleId)
    {
        $query = "SELECT
                    si.*,
                    p.product_name
                  FROM sale_items si
                  INNER JOIN products p ON si.product_id = p.id
                  WHERE si.sale_id = :sale_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":sale_id", $saleId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
