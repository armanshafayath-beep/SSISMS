
<?php

class User
{
    private $conn;
    private $table = "users";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Register a new staff account
    public function register($name, $email, $password)
    {
        $query = "INSERT INTO " . $this->table . "
                  (name, email, password, role, created_at)
                  VALUES
                  (:name, :email, :password, :role, CURRENT_TIMESTAMP)";

        $stmt = $this->conn->prepare($query);

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
            
        );

        $stmt->bindValue(":name", $name);
        $stmt->bindValue(":email", $email);
        $stmt->bindValue(":password", $hashedPassword);
        $stmt->bindValue(":role", "staff");

        return $stmt->execute();
    }

    // Find user by email
    public function findByEmail($email)
    {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE email = :email
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":email", $email);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Verify login credentials
    public function login($email, $password)
    {
        $user = $this->findByEmail($email);

        if ($user && password_verify($password, $user["password"])) {
            return $user;
        }

        return false;
    }

    // Get user by ID
    public function getById($id)
    {
        $query = "SELECT id, name, email, role, created_at
                  FROM " . $this->table . "
                  WHERE id = :id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":id", $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
