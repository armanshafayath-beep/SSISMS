
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

require_once "../config/database.php";
require_once "../classes/Product.php";

try {

    $database = new Database();
    $db = $database->connect();

    $productModel = new Product($db);

    $search = trim($_GET["search"] ?? "");
    $categoryFilter = trim($_GET["category"] ?? "");

    if ($categoryFilter !== "" && !ctype_digit($categoryFilter)) {
        $categoryFilter = "";
    }

    $page = max(1, (int)($_GET["page"] ?? 1));
    $limit = 10;

    $totalProducts = $productModel->countAll(
        $search,
        $categoryFilter
    );

    $totalPages = max(1, (int)ceil($totalProducts / $limit));

    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $limit;

    $products = $productModel->getPaginated(
        $search,
        $categoryFilter,
        $limit,
        $offset
    );

    echo json_encode([
        "success" => true,
        "products" => $products,
        "totalProducts" => $totalProducts,
        "totalPages" => $totalPages,
        "currentPage" => $page
    ]);

} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load products. Please try again."
    ]);
}
