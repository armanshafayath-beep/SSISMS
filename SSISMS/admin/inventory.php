
<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$database = new Database();
$conn = $database->connect();

$search = trim($_GET["search"] ?? "");
$categoryId = $_GET["category"] ?? "";
$status = $_GET["status"] ?? "";

$limit = 10;
$page = isset($_GET["page"]) ? max(1, (int) $_GET["page"]) : 1;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if ($search !== "") {
    $where[] = "p.product_name LIKE :search";
    $params[":search"] = "%" . $search . "%";
}

if ($categoryId !== "") {
    $where[] = "p.category_id = :category_id";
    $params[":category_id"] = (int) $categoryId;
}

if ($status === "in") {
    $where[] = "p.quantity > p.low_stock_limit";
} elseif ($status === "low") {
    $where[] = "p.quantity > 0 AND p.quantity <= p.low_stock_limit";
} elseif ($status === "out") {
    $where[] = "p.quantity <= 0";
}

$whereSQL = count($where) > 0
    ? " WHERE " . implode(" AND ", $where)
    : "";

$countQuery = "SELECT COUNT(*) FROM products p" . $whereSQL;
$countStmt = $conn->prepare($countQuery);

foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}

$countStmt->execute();

$totalProducts = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}

$productQuery = "
    SELECT p.*, c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $whereSQL
    ORDER BY p.product_name ASC
    LIMIT :limit OFFSET :offset
";

$productStmt = $conn->prepare($productQuery);

foreach ($params as $key => $value) {
    $productStmt->bindValue($key, $value);
}

$productStmt->bindValue(":limit", $limit, PDO::PARAM_INT);
$productStmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$productStmt->execute();

$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$stats = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN quantity > low_stock_limit THEN 1 ELSE 0 END) AS in_stock,
        SUM(CASE WHEN quantity > 0 AND quantity <= low_stock_limit THEN 1 ELSE 0 END) AS low_stock,
        SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END) AS out_stock
    FROM products
")->fetch(PDO::FETCH_ASSOC);

function stockStatus($quantity, $lowLimit)
{
    if ($quantity <= 0) {
        return ["Out of Stock", "out"];
    }

    if ($quantity <= $lowLimit) {
        return ["Low Stock", "low"];
    }

    return ["In Stock", "in"];
}

function pageUrl($pageNumber)
{
    $query = $_GET;
    $query["page"] = $pageNumber;

    return "inventory.php?" . http_build_query($query);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inventory Management | SSISMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #F4F5FA;
            font-family: 'Inter', sans-serif;
            color: #252B48;
        }

        .sidebar {
            width: 255px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #252B48;
            padding: 28px 18px;
            color: white;
            overflow-y: auto;
        }

        .brand {
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 35px;
            padding-left: 10px;
        }

        .brand span {
            color: #F3A65A;
        }

        .menu-label {
            font-size: 11px;
            color: #A7AAC0;
            font-weight: 700;
            letter-spacing: 1.3px;
            margin: 25px 10px 10px;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: #D7D9E7;
            padding: 12px 13px;
            margin: 4px 0;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 500;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #6558D3;
            color: white;
        }

        .logout {
            margin-top: 30px !important;
            color: #F3A65A !important;
        }

        .main {
            margin-left: 255px;
            padding: 35px;
        }

        .page-title {
            font-size: 27px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .subtitle {
            color: #85899F;
            font-size: 13px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 22px;
            height: 100%;
            border: 1px solid #ECECF4;
            box-shadow: 0 4px 15px rgba(37, 43, 72, 0.04);
        }

        .stat-label {
            color: #85899F;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-number {
            font-size: 29px;
            font-weight: 800;
            margin-top: 10px;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            background: #F0EEFF;
            color: #6558D3;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            padding: 24px;
            border: 1px solid #ECECF4;
            box-shadow: 0 4px 15px rgba(37, 43, 72, 0.04);
            margin-top: 25px;
        }

        .section-title {
            font-size: 17px;
            font-weight: 800;
            margin-bottom: 20px;
        }

        .form-control,
        .form-select {
            border: 1px solid #E3E4ED;
            border-radius: 9px;
            padding: 11px 13px;
            font-size: 13px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #6558D3;
            box-shadow: 0 0 0 3px rgba(101, 88, 211, 0.10);
        }

        .btn-purple {
            background: #6558D3;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 11px 19px;
            font-size: 13px;
            font-weight: 700;
        }

        .btn-purple:hover {
            background: #5144BD;
            color: white;
        }

        .btn-light-custom {
            background: #F0EEFF;
            color: #6558D3;
            border-radius: 9px;
            padding: 11px 17px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .table {
            vertical-align: middle;
            font-size: 13px;
            white-space: nowrap;
        }

        .table thead th {
            background: #F7F7FC;
            color: #85899F;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 15px 12px;
            border-bottom: 1px solid #ECECF4;
        }

        .table tbody td {
            padding: 16px 12px;
            border-color: #F0F0F5;
        }

        .product-name {
            font-weight: 700;
            color: #252B48;
        }

        .badge-stock {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .stock-in {
            background: #E5F7EF;
            color: #198754;
        }

        .stock-low {
            background: #FFF1DF;
            color: #C47A1B;
        }

        .stock-out {
            background: #FCE8E8;
            color: #C03939;
        }

        .pagination .page-link {
            color: #6558D3;
            border-radius: 7px;
            margin: 0 3px;
            font-size: 12px;
        }

        .pagination .active .page-link {
            background: #6558D3;
            border-color: #6558D3;
            color: white;
        }

        .empty-state {
            padding: 45px 15px;
            text-align: center;
            color: #85899F;
        }

        .footer {
            text-align: center;
            color: #999CAF;
            font-size: 12px;
            margin-top: 35px;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 210px;
            }

            .main {
                margin-left: 210px;
                padding: 25px;
            }
        }

        @media (max-width: 650px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .page-title {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">SSI<span>SMS</span></div>

    <div class="menu-label">MAIN MENU</div>

    <a href="../index.php">▦ Dashboard</a>

    <div class="menu-label">MANAGEMENT</div>

    <a href="products.php">▣ Products</a>
    <a href="categories.php">▤ Categories</a>
    <a href="inventory.php" class="active">▥ Inventory</a>
    <a href="pos.php">▧ POS & Sales</a>
    <a href="customers.php">♙ Customers</a>
    <a href="credit_ledger.php">৳ Credit Ledger</a>

    <div class="menu-label">BUSINESS</div>

    <a href="reports.php">▤ Reports</a>
    <a href="../profile.php">⚙ Profile</a>

    <a href="../logout.php" class="logout">↪ Logout</a>

</aside>

<main class="main">

    <h1 class="page-title">Inventory Management</h1>

    <p class="subtitle">
        Monitor product quantities and keep track of your shop stock.
    </p>

    <div class="row g-3">

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Products</div>
                        <div class="stat-number">
                            <?= (int) $stats["total"] ?>
                        </div>
                    </div>
                    <div class="stat-icon">▣</div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">In Stock</div>
                        <div class="stat-number text-success">
                            <?= (int) $stats["in_stock"] ?>
                        </div>
                    </div>
                    <div class="stat-icon">✓</div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Low Stock</div>
                        <div class="stat-number" style="color:#C47A1B;">
                            <?= (int) $stats["low_stock"] ?>
                        </div>
                    </div>
                    <div class="stat-icon" style="background:#FFF1DF;color:#C47A1B;">!</div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Out of Stock</div>
                        <div class="stat-number text-danger">
                            <?= (int) $stats["out_stock"] ?>
                        </div>
                    </div>
                    <div class="stat-icon" style="background:#FCE8E8;color:#C03939;">×</div>
                </div>
            </div>
        </div>

    </div>

    <div class="content-card">

        <h2 class="section-title">Stock Overview</h2>

        <form method="GET" action="inventory.php">

            <div class="row g-3 align-items-end">

                <div class="col-lg-4">
                    <label class="form-label small fw-bold">Search Product</label>
                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Enter product name..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div class="col-lg-3">
                    <label class="form-label small fw-bold">Category</label>

                    <select name="category" class="form-select">
                        <option value="">All Categories</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int) $category["id"] ?>"
                                <?= $categoryId == $category["id"] ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($category["category_name"]) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="col-lg-3">
                    <label class="form-label small fw-bold">Stock Status</label>

                    <select name="status" class="form-select">
                        <option value="">All Stock Status</option>
                        <option value="in" <?= $status === "in" ? "selected" : "" ?>>In Stock</option>
                        <option value="low" <?= $status === "low" ? "selected" : "" ?>>Low Stock</option>
                        <option value="out" <?= $status === "out" ? "selected" : "" ?>>Out of Stock</option>
                    </select>
                </div>

                <div class="col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn-purple w-100">
                        Search
                    </button>
                </div>

                <div class="col-12">
                    <a href="inventory.php" class="btn-light-custom">
                        Reset Filters
                    </a>
                </div>

            </div>

        </form>

    </div>

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <h2 class="section-title mb-0">Product Stock List</h2>

            <span class="small text-secondary">
                Showing <?= count($products) ?> of <?= $totalProducts ?> products
            </span>

        </div>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Available Quantity</th>
                        <th>Low Stock Limit</th>
                        <th>Stock Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($products) > 0): ?>

                        <?php foreach ($products as $index => $product): ?>

                            <?php
                                [$statusText, $statusClass] = stockStatus(
                                    (int) $product["quantity"],
                                    (int) $product["low_stock_limit"]
                                );
                            ?>

                            <tr>
                                <td><?= $offset + $index + 1 ?></td>

                                <td class="product-name">
                                    <?= htmlspecialchars($product["product_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product["category_name"] ?? "Uncategorized") ?>
                                </td>

                                <td class="fw-bold">
                                    <?= (int) $product["quantity"] ?>
                                </td>

                                <td>
                                    <?= (int) $product["low_stock_limit"] ?>
                                </td>

                                <td>
                                    <span class="badge-stock stock-<?= $statusClass ?>">
                                        <?= $statusText ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <div style="font-size:35px;margin-bottom:10px;">▥</div>
                                    <strong>No products found.</strong>
                                    <p class="small mb-0 mt-2">
                                        Add products from Product Management to monitor inventory.
                                    </p>
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if ($totalPages > 1): ?>

            <nav class="mt-3">

                <ul class="pagination justify-content-end">

                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= htmlspecialchars(pageUrl($page - 1)) ?>">
                                Previous
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $page === $i ? "active" : "" ?>">
                            <a class="page-link" href="<?= htmlspecialchars(pageUrl($i)) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= htmlspecialchars(pageUrl($page + 1)) ?>">
                                Next
                            </a>
                        </li>
                    <?php endif; ?>

                </ul>

            </nav>

        <?php endif; ?>

    </div>

    <div class="footer">
        © 2026 SSISMS. All rights reserved.<br>
        Small Shop Inventory & Sales Management System
    </div>

</main>

</body>
</html>
