<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Product.php";

$database = new Database();
$db = $database->connect();
$productModel = new Product($db);

// Get current user's role directly from database
$roleQuery = $db->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
$roleQuery->execute(["id" => $_SESSION["user_id"]]);
$currentUserRole = strtolower((string)$roleQuery->fetchColumn());

$isAdmin = ($currentUserRole === "admin");

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";
$editProduct = null;

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    if ($action === "save") {

        $id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);

        $name = trim($_POST["product_name"] ?? "");
        $categoryId = filter_input(INPUT_POST, "category_id", FILTER_VALIDATE_INT);
        $purchasePrice = $_POST["purchase_price"] ?? "";
        $sellingPrice = $_POST["selling_price"] ?? "";
        $quantity = filter_var($_POST["quantity"] ?? "", FILTER_VALIDATE_INT);
        $lowStock = filter_var($_POST["low_stock_limit"] ?? "", FILTER_VALIDATE_INT);

        if (
            $name === "" ||
            strlen($name) > 150 ||
            !$categoryId ||
            !is_numeric($purchasePrice) ||
            !is_numeric($sellingPrice) ||
            $quantity === false ||
            $lowStock === false ||
            $quantity < 0 ||
            $lowStock < 0 ||
            (float)$purchasePrice < 0 ||
            (float)$sellingPrice < 0 ||
            (float)$purchasePrice > 99999999.99 ||
            (float)$sellingPrice > 99999999.99
        ) {
            $message = "Please enter valid product information.";
            $messageType = "danger";

        } else {

            $data = [
                "category_id" => $categoryId,
                "product_name" => $name,
                "purchase_price" => $purchasePrice,
                "selling_price" => $sellingPrice,
                "quantity" => $quantity,
                "low_stock_limit" => $lowStock
            ];

            try {

                if ($id) {
                    $productModel->update($id, $data);
                    $message = "Product updated successfully!";
                } else {
                    $productModel->create($data);
                    $message = "Product added successfully!";
                }

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: products.php?status=" . urlencode($message));
                exit;

            } catch (PDOException $e) {
                $message = "Unable to save product. Please check the information.";
                $messageType = "danger";
            }
        }
    }

    // Only Admin can delete products
    if ($action === "delete") {

        if (!$isAdmin) {

            http_response_code(403);
            $message = "Access denied! Only Admin can delete products.";
            $messageType = "danger";

        } else {

            $id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);

            if ($id) {

                try {

                    $productModel->delete($id);

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                    header("Location: products.php?status=" . urlencode("Product deleted successfully!"));
                    exit;

                } catch (PDOException $e) {
                    $message = "This product cannot be deleted because it is used in existing sales.";
                    $messageType = "danger";
                }

            } else {
                $message = "Invalid product information.";
                $messageType = "danger";
            }
        }
    }
}

if (isset($_GET["status"])) {
    $message = $_GET["status"];
}

// Edit mode
if (isset($_GET["edit"])) {

    $editId = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

    if ($editId) {
        $editProduct = $productModel->getById($editId);
    }
}

// Search and filter
$search = trim($_GET["search"] ?? "");
$categoryFilter = trim($_GET["category"] ?? "");

if ($categoryFilter !== "" && !ctype_digit($categoryFilter)) {
    $categoryFilter = "";
}

$page = max(1, (int)($_GET["page"] ?? 1));
$limit = 10;

$totalProducts = $productModel->countAll($search, $categoryFilter);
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

// Get categories
$categoryQuery = $db->query(
    "SELECT id, category_name FROM categories ORDER BY category_name ASC"
);

$categories = $categoryQuery->fetchAll(PDO::FETCH_ASSOC);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Product Management | SSISMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #252B48;
            --purple: #6558D3;
            --purple-light: #EFEDFF;
            --orange: #F3A65A;
            --background: #F4F5FA;
            --white: #FFFFFF;
            --text: #30364F;
            --muted: #8990A5;
            --border: #E9EAF2;
        }

        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
        }

        .sidebar {
            width: 255px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--navy);
            padding: 30px 20px;
            color: white;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .brand {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 42px;
            padding-left: 8px;
            letter-spacing: -1px;
        }

        .brand span {
            color: var(--orange);
        }

        .sidebar-label {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.6px;
            color: #9299B5;
            margin: 20px 10px 12px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 13px;
            margin-bottom: 6px;
            border-radius: 9px;
            color: #C5C9DA;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: 0.2s;
        }

        .nav-link:hover {
            background: #363D60;
            color: white;
        }

        .nav-link.active {
            background: var(--purple);
            color: white;
        }

        .nav-icon {
            width: 20px;
            text-align: center;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        .main-content {
            margin-left: 255px;
            padding: 32px 38px;
            min-height: 100vh;
        }

        .topbar {
            background: white;
            padding: 19px 25px;
            border: 1px solid var(--border);
            border-radius: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .page-title {
            font-size: 23px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 5px;
        }

        .page-subtitle {
            font-size: 12px;
            color: var(--muted);
            margin: 0;
        }

        .btn-primary-custom {
            background: var(--purple);
            border: none;
            color: white;
            padding: 12px 18px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
        }

        .btn-primary-custom:hover {
            background: var(--navy);
            color: white;
        }

        .stat-card, .content-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
        }

        .stat-card {
            padding: 20px;
            height: 100%;
        }

        .stat-label {
            color: var(--muted);
            font-size: 11px;
            font-weight: 600;
        }

        .stat-value {
            color: var(--navy);
            font-size: 27px;
            font-weight: 800;
            margin-top: 9px;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--purple-light);
            color: var(--purple);
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 19px;
        }

        .content-card {
            padding: 23px;
            margin-top: 23px;
        }

        .section-heading {
            color: var(--navy);
            font-size: 16px;
            font-weight: 800;
        }

        .form-label {
            color: var(--text);
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 11px 12px;
            font-size: 12px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(101, 88, 211, 0.12);
        }

        .table {
            font-size: 12px;
            vertical-align: middle;
            min-width: 850px;
        }

        .table thead th {
            background: #F8F8FC;
            color: var(--muted);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 12px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        .table tbody td {
            padding: 15px 12px;
            border-color: var(--border);
            color: var(--text);
        }

        .product-name {
            font-weight: 700;
            color: var(--navy);
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-normal {
            background: #E8F7EF;
            color: #238451;
        }

        .status-low {
            background: #FFF2E4;
            color: #B86C20;
        }

        .status-out {
            background: #FCE9E9;
            color: #C34242;
        }

        .action-btn {
            border: 1px solid var(--border);
            background: white;
            border-radius: 7px;
            padding: 6px 9px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
        }

        .edit-btn {
            color: var(--purple);
        }

        .delete-btn {
            color: #D34B4B;
        }

        .pagination .page-link {
            color: var(--purple);
            border-color: var(--border);
            font-size: 11px;
        }

        .pagination .active .page-link {
            background: var(--purple);
            border-color: var(--purple);
            color: white;
        }

        .empty-state {
            padding: 40px 15px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }

        .footer {
            text-align: center;
            color: #A0A5B5;
            font-size: 10px;
            margin-top: 35px;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .brand {
                margin-bottom: 15px;
            }

            .sidebar-bottom {
                margin-top: 10px;
            }

            .main-content {
                margin-left: 0;
                padding: 18px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">SSI<span>SMS</span></div>

    <div class="sidebar-label">MAIN MENU</div>

    <a href="../index.php" class="nav-link">
        <span class="nav-icon">▦</span> Dashboard
    </a>

    <div class="sidebar-label">MANAGEMENT</div>

    <a href="products.php" class="nav-link active">
        <span class="nav-icon">▣</span> Products
    </a>

    <a href="categories.php" class="nav-link">
        <span class="nav-icon">▤</span> Categories
    </a>

    <a href="inventory.php" class="nav-link">
        <span class="nav-icon">▥</span> Inventory
    </a>

    <a href="pos.php" class="nav-link">
        <span class="nav-icon">▧</span> POS & Sales
    </a>

    <a href="customers.php" class="nav-link">
        <span class="nav-icon">♙</span> Customers
    </a>

    <a href="credit_ledger.php" class="nav-link">
        <span class="nav-icon">৳</span> Credit Ledger
    </a>

    <div class="sidebar-label">BUSINESS</div>

    <a href="reports.php" class="nav-link">
        <span class="nav-icon">▤</span> Reports
    </a>

    <a href="../profile.php" class="nav-link">
        <span class="nav-icon">⚙</span> Profile
    </a>

    <div class="sidebar-bottom">
        <a href="../logout.php" class="nav-link">
            <span class="nav-icon">↪</span> Logout
        </a>
    </div>

</aside>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1 class="page-title">Product Management</h1>
            <p class="page-subtitle">Manage your shop products, prices and stock.</p>
        </div>

        <a href="#productForm" class="btn btn-primary-custom">
            + Add New Product
        </a>
    </header>

    <?php if ($message !== ""): ?>
        <div class="alert alert-<?php echo e($messageType); ?> alert-dismissible fade show mt-3" role="alert">
            <?php echo e($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mt-2">

        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">TOTAL PRODUCTS</div>
                        <div class="stat-value" id="totalProducts"><?php echo $totalProducts; ?></div>
                    </div>
                    <div class="stat-icon">▣</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">CURRENT PAGE</div>
                        <div class="stat-value" id="currentPage"><?php echo $page; ?> / <?php echo $totalPages; ?></div>
                    </div>
                    <div class="stat-icon">▤</div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">ITEMS PER PAGE</div>
                        <div class="stat-value">10</div>
                    </div>
                    <div class="stat-icon">▥</div>
                </div>
            </div>
        </div>

    </div>

    <section class="content-card" id="productForm">

        <h2 class="section-heading mb-4">
            <?php echo $editProduct ? "Update Product" : "Add New Product"; ?>
        </h2>

        <?php if (count($categories) === 0): ?>

            <div class="alert alert-warning mb-0">
                No categories found. Please create a category before adding products.
            </div>

        <?php else: ?>

            <form method="POST" action="products.php" class="row g-3">

                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_token"]); ?>">
                <input type="hidden" name="action" value="save">

                <input type="hidden" name="product_id"
                       value="<?php echo e($editProduct["id"] ?? ""); ?>">

                <div class="col-12 col-md-6">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="product_name" class="form-control"
                           maxlength="150" required
                           placeholder="Enter product name"
                           value="<?php echo e($editProduct["product_name"] ?? ""); ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">Product Category</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo e($category["id"]); ?>"
                                <?php echo (
                                    isset($editProduct["category_id"]) &&
                                    $editProduct["category_id"] == $category["id"]
                                ) ? "selected" : ""; ?>>

                                <?php echo e($category["category_name"]); ?>

                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">Purchase Price</label>
                    <input type="number" name="purchase_price" class="form-control"
                           min="0" max="99999999.99" step="0.01" required
                           placeholder="0.00"
                           value="<?php echo e($editProduct["purchase_price"] ?? ""); ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">Selling Price</label>
                    <input type="number" name="selling_price" class="form-control"
                           min="0" max="99999999.99" step="0.01" required
                           placeholder="0.00"
                           value="<?php echo e($editProduct["selling_price"] ?? ""); ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">Available Quantity</label>
                    <input type="number" name="quantity" class="form-control"
                           min="0" step="1" required
                           placeholder="Enter stock quantity"
                           value="<?php echo e($editProduct["quantity"] ?? ""); ?>">
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label">Low Stock Limit</label>
                    <input type="number" name="low_stock_limit" class="form-control"
                           min="0" step="1" required
                           placeholder="Example: 5"
                           value="<?php echo e($editProduct["low_stock_limit"] ?? ""); ?>">
                </div>

                <div class="col-12 d-flex gap-2">

                    <button type="submit" class="btn btn-primary-custom">
                        <?php echo $editProduct ? "Update Product" : "Save Product"; ?>
                    </button>

                    <?php if ($editProduct): ?>
                        <a href="products.php" class="btn btn-light btn-sm px-3">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        <?php endif; ?>

    </section>

    <section class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h2 class="section-heading mb-1">Product Inventory</h2>
                <p class="page-subtitle">
                    Showing <?php echo count($products); ?> of <?php echo $totalProducts; ?> products
                </p>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-4" id="productSearchForm">

            <div class="col-12 col-md-5">
                <input type="search" name="search" class="form-control"
                       placeholder="Search product name..."
                       value="<?php echo e($search); ?>">
            </div>

            <div class="col-12 col-md-4">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>

                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo e($category["id"]); ?>"
                            <?php echo $categoryFilter == $category["id"] ? "selected" : ""; ?>>

                            <?php echo e($category["category_name"]); ?>

                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="col-6 col-md-1">
                <button type="submit" class="btn btn-primary-custom w-100">
                    Search
                </button>
            </div>

            <div class="col-6 col-md-2">
                <a href="products.php" class="btn btn-light w-100 btn-sm py-2">
                    Reset
                </a>
            </div>

        </form>

        <div id="productLoading" class="alert alert-info py-2 mb-3" style="display:none;" role="status">
            Loading products...
        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Purchase Price</th>
                        <th>Selling Price</th>
                        <th>Quantity</th>
                        <th>Stock Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="productTableBody">

                <?php if (count($products) > 0): ?>

                    <?php foreach ($products as $item): ?>

                        <?php
                        if ((int)$item["quantity"] === 0) {
                            $stockStatus = "Out of Stock";
                            $stockClass = "status-out";
                        } elseif ((int)$item["quantity"] <= (int)$item["low_stock_limit"]) {
                            $stockStatus = "Low Stock";
                            $stockClass = "status-low";
                        } else {
                            $stockStatus = "In Stock";
                            $stockClass = "status-normal";
                        }
                        ?>

                        <tr>

                            <td>
                                <span class="product-name">
                                    <?php echo e($item["product_name"]); ?>
                                </span>
                            </td>

                            <td><?php echo e($item["category_name"] ?? "Uncategorized"); ?></td>

                            <td>৳<?php echo number_format((float)$item["purchase_price"], 2); ?></td>

                            <td>৳<?php echo number_format((float)$item["selling_price"], 2); ?></td>

                            <td><?php echo e($item["quantity"]); ?></td>

                            <td>
                                <span class="status <?php echo $stockClass; ?>">
                                    <?php echo $stockStatus; ?>
                                </span>
                            </td>

                            <td>
                                <div class="d-flex gap-2">

                                    <a href="products.php?edit=<?php echo e($item["id"]); ?>"
                                       class="action-btn edit-btn">
                                        Edit
                                    </a>

                                    <?php if ($isAdmin): ?>

                                        <form method="POST" action="products.php"
                                              onsubmit="return confirm('Are you sure you want to delete this product?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?php echo e($_SESSION["csrf_token"]); ?>">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="product_id"
                                                   value="<?php echo e($item["id"]); ?>">

                                            <button type="submit" class="action-btn delete-btn">
                                                Delete
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                No products found. Add your first product to get started.
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div id="productPagination"></div>

        <?php if ($totalPages > 1): ?>

            <nav class="mt-3">
                <ul class="pagination justify-content-end flex-wrap">

                    <?php
                    $queryParams = [
                        "search" => $search,
                        "category" => $categoryFilter
                    ];
                    ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <?php
                        $queryParams["page"] = $i;
                        $pageUrl = "products.php?" . http_build_query($queryParams);
                        ?>

                        <li class="page-item <?php echo $page === $i ? "active" : ""; ?>">
                            <a class="page-link" href="<?php echo e($pageUrl); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>

                    <?php endfor; ?>

                </ul>
            </nav>

        <?php endif; ?>

    </section>

    <footer class="footer">
        © <?php echo date("Y"); ?> SSISMS. All rights reserved.
        <br>
        Small Shop Inventory & Sales Management System
    </footer>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const searchForm = document.getElementById("productSearchForm");
    const searchInput = searchForm.querySelector('input[name="search"]');
    const categorySelect = searchForm.querySelector('select[name="category"]');
    const tableBody = document.getElementById("productTableBody");
    const loading = document.getElementById("productLoading");
    const pagination = document.getElementById("productPagination");
    const totalProductsElement = document.getElementById("totalProducts");
    const currentPageElement = document.getElementById("currentPage");

    const isAdmin = <?php echo $isAdmin ? "true" : "false"; ?>;

    let currentSearch = searchInput.value;
    let currentCategory = categorySelect.value;

    function escapeHTML(value) {
        return String(value ?? "").replace(/[&<>"']/g, function (character) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[character];
        });
    }

    function formatMoney(value) {
        return "৳" + Number(value).toFixed(2);
    }

    function renderProducts(products) {

        if (!products.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            No products found. Add your first product to get started.
                        </div>
                    </td>
                </tr>`;
            return;
        }

        let rows = "";

        products.forEach(function (item) {

            let stockStatus = "In Stock";
            let stockClass = "status-normal";

            if (Number(item.quantity) === 0) {
                stockStatus = "Out of Stock";
                stockClass = "status-out";
            } else if (Number(item.quantity) <= Number(item.low_stock_limit)) {
                stockStatus = "Low Stock";
                stockClass = "status-low";
            }

            let deleteButton = "";

            if (isAdmin) {
                deleteButton = `
                    <form method="POST" action="products.php"
                          onsubmit="return confirm('Are you sure you want to delete this product?');">

                        <input type="hidden" name="csrf_token"
                               value="<?php echo e($_SESSION["csrf_token"]); ?>">

                        <input type="hidden" name="action" value="delete">

                        <input type="hidden" name="product_id"
                               value="${escapeHTML(item.id)}">

                        <button type="submit" class="action-btn delete-btn">
                            Delete
                        </button>
                    </form>`;
            }

            rows += `
                <tr>
                    <td><span class="product-name">${escapeHTML(item.product_name)}</span></td>
                    <td>${escapeHTML(item.category_name || "Uncategorized")}</td>
                    <td>${formatMoney(item.purchase_price)}</td>
                    <td>${formatMoney(item.selling_price)}</td>
                    <td>${escapeHTML(item.quantity)}</td>
                    <td><span class="status ${stockClass}">${stockStatus}</span></td>
                    <td>
                        <div class="d-flex gap-2">
                            <a href="products.php?edit=${encodeURIComponent(item.id)}"
                               class="action-btn edit-btn">Edit</a>
                            ${deleteButton}
                        </div>
                    </td>
                </tr>`;
        });

        tableBody.innerHTML = rows;
    }

    function renderPagination(totalPages, page) {

        if (totalPages <= 1) {
            pagination.innerHTML = "";
            return;
        }

        let links = '<ul class="pagination justify-content-end flex-wrap">';

        for (let i = 1; i <= totalPages; i++) {
            links += `
                <li class="page-item ${i === page ? "active" : ""}">
                    <a class="page-link ajax-page-link" href="#"
                       data-page="${i}">${i}</a>
                </li>`;
        }

        links += "</ul>";
        pagination.innerHTML = links;
    }

    async function loadProducts(page = 1) {

        loading.style.display = "block";
        tableBody.style.opacity = "0.45";

        const params = new URLSearchParams({
            search: currentSearch,
            category: currentCategory,
            page: page
        });

        try {

            const response = await fetch("../api/fetch_products.php?" + params.toString(), {
                method: "GET",
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Unable to load products.");
            }

            renderProducts(result.products);

            totalProductsElement.textContent = result.totalProducts;
            currentPageElement.textContent = result.currentPage + " / " + result.totalPages;

            renderPagination(result.totalPages, result.currentPage);

            const newUrl = new URL(window.location.href);

            if (currentSearch) {
                newUrl.searchParams.set("search", currentSearch);
            } else {
                newUrl.searchParams.delete("search");
            }

            if (currentCategory) {
                newUrl.searchParams.set("category", currentCategory);
            } else {
                newUrl.searchParams.delete("category");
            }

            newUrl.searchParams.set("page", result.currentPage);
            window.history.replaceState({}, "", newUrl);

        } catch (error) {

            tableBody.innerHTML = `
                <tr>
                    <td colspan="7">
                        <div class="alert alert-danger mb-0">
                            ${escapeHTML(error.message)}
                        </div>
                    </td>
                </tr>`;

        } finally {

            loading.style.display = "none";
            tableBody.style.opacity = "1";
        }
    }

    searchForm.addEventListener("submit", function (event) {
        event.preventDefault();

        currentSearch = searchInput.value.trim();
        currentCategory = categorySelect.value;

        loadProducts(1);
    });

    categorySelect.addEventListener("change", function () {
        currentSearch = searchInput.value.trim();
        currentCategory = categorySelect.value;

        loadProducts(1);
    });

    searchForm.querySelector('a[href="products.php"]').addEventListener("click", function (event) {
        event.preventDefault();

        searchInput.value = "";
        categorySelect.value = "";

        currentSearch = "";
        currentCategory = "";

        loadProducts(1);
    });

    pagination.addEventListener("click", function (event) {
        const link = event.target.closest(".ajax-page-link");

        if (!link) {
            return;
        }

        event.preventDefault();
        loadProducts(Number(link.dataset.page));
    });

});
</script>

</body>
</html>
