
<?php

class Category
{
    private $conn;
    private $table = "categories";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Create category
    public function create($name, $description)
    {
        $query = "INSERT INTO " . $this->table . "
                  (category_name, description)
                  VALUES (:name, :description)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":name", $name);
        $stmt->bindValue(":description", $description);

        return $stmt->execute();
    }

    // Get all categories
    public function getAll($search = "")
    {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE category_name LIKE :search
                  ORDER BY id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":search", "%" . $search . "%");
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get category by ID
    public function getById($id)
    {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Update category
    public function update($id, $name, $description)
    {
        $query = "UPDATE " . $this->table . "
                  SET category_name = :name,
                      description = :description
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":name", $name);
        $stmt->bindValue(":description", $description);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    // Delete category
    public function delete($id)
    {
        $query = "DELETE FROM " . $this->table . "
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);

        return $stmt->execute();
    }
}
