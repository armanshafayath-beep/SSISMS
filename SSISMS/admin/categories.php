
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Category.php";

$database = new Database();
$db = $database->connect();
$categoryModel = new Category($db);

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";
$editCategory = null;

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Handle create, update and delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $action = $_POST["action"] ?? "";

    try {

        if ($action === "save") {

            $id = filter_input(INPUT_POST, "category_id", FILTER_VALIDATE_INT);
            $name = trim($_POST["category_name"] ?? "");
            $description = trim($_POST["description"] ?? "");

            if ($name === "" || strlen($name) > 100) {
                $message = "Category name is required and must not exceed 100 characters.";
                $messageType = "danger";

            } else {

                if ($id) {
                    $categoryModel->update($id, $name, $description);
                    $message = "Category updated successfully!";
                } else {
                    $categoryModel->create($name, $description);
                    $message = "Category created successfully!";
                }

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: categories.php?status=" . urlencode($message));
                exit;
            }
        }

        if ($action === "delete") {

            $id = filter_input(INPUT_POST, "category_id", FILTER_VALIDATE_INT);

            if ($id) {
                $categoryModel->delete($id);

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: categories.php?status=" . urlencode("Category deleted successfully!"));
                exit;
            }
        }

    } catch (PDOException $e) {

        if ($e->getCode() === "23000") {
            $message = "This category is already in use by a product and cannot be deleted.";
        } else {
            $message = "Something went wrong. Please try again.";
        }

        $messageType = "danger";
    }
}

if (isset($_GET["status"])) {
    $message = $_GET["status"];
}

// Edit category
if (isset($_GET["edit"])) {

    $editId = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

    if ($editId) {
        $editCategory = $categoryModel->getById($editId);
    }
}

// Search and pagination
$search = trim($_GET["search"] ?? "");

$page = max(1, (int)($_GET["page"] ?? 1));
$limit = 10;

$allCategories = $categoryModel->getAll($search);

$totalCategories = count($allCategories);
$totalPages = max(1, (int)ceil($totalCategories / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$categories = array_slice($allCategories, ($page - 1) * $limit, $limit);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Category Management | SSISMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #252B48;
            --purple: #6558D3;
            --purple-light: #EFEDFF;
            --orange: #F3A65A;
            --background: #F4F5FA;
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

        .content-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            margin-top: 23px;
        }

        .section-heading {
            font-size: 16px;
            font-weight: 800;
            color: var(--navy);
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
        }

        .stat-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
        }

        .stat-value {
            font-size: 27px;
            font-weight: 800;
            color: var(--navy);
            margin-top: 8px;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--purple-light);
            color: var(--purple);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .form-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 8px;
        }

        .form-control {
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 11px 12px;
            font-size: 12px;
        }

        .form-control:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(101, 88, 211, 0.12);
        }

        .btn-primary-custom {
            background: var(--purple);
            border: none;
            color: white;
            padding: 11px 18px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
        }

        .btn-primary-custom:hover {
            background: var(--navy);
            color: white;
        }

        .table {
            font-size: 12px;
            vertical-align: middle;
            min-width: 550px;
        }

        .table thead th {
            background: #F8F8FC;
            color: var(--muted);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 12px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 16px 12px;
            border-color: var(--border);
        }

        .category-name {
            font-weight: 700;
            color: var(--navy);
        }

        .category-badge {
            background: var(--purple-light);
            color: var(--purple);
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .action-btn {
            border: 1px solid var(--border);
            background: white;
            border-radius: 7px;
            padding: 6px 10px;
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
            padding: 35px;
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

    <a href="products.php" class="nav-link">
        <span class="nav-icon">▣</span> Products
    </a>

    <a href="categories.php" class="nav-link active">
        <span class="nav-icon">▤</span> Categories
    </a>

    <a href="../index.php" class="nav-link">
        <span class="nav-icon">▥</span> Inventory
    </a>

    <a href="../index.php" class="nav-link">
        <span class="nav-icon">▧</span> POS & Sales
    </a>

    <a href="../index.php" class="nav-link">
        <span class="nav-icon">♙</span> Customers
    </a>

    <a href="../index.php" class="nav-link">
        <span class="nav-icon">৳</span> Credit Ledger
    </a>

    <div class="sidebar-label">BUSINESS</div>

    <a href="../index.php" class="nav-link">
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
        <h1 class="page-title">Category Management</h1>
        <p class="page-subtitle">Organize and manage your shop product categories.</p>
    </header>

    <?php if ($message !== ""): ?>
        <div class="alert alert-<?php echo e($messageType); ?> alert-dismissible fade show mt-3">
            <?php echo e($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mt-2">

        <div class="col-12 col-md-6">
            <div class="stat-card d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">TOTAL CATEGORIES</div>
                    <div class="stat-value"><?php echo $totalCategories; ?></div>
                </div>
                <div class="stat-icon">▤</div>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="stat-card d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-label">ITEMS PER PAGE</div>
                    <div class="stat-value">10</div>
                </div>
                <div class="stat-icon">▦</div>
            </div>
        </div>

    </div>

    <section class="content-card" id="categoryForm">

        <h2 class="section-heading mb-4">
            <?php echo $editCategory ? "Update Category" : "Add New Category"; ?>
        </h2>

        <form method="POST" action="categories.php" class="row g-3">

            <input type="hidden" name="csrf_token"
                   value="<?php echo e($_SESSION["csrf_token"]); ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="category_id"
                   value="<?php echo e($editCategory["id"] ?? ""); ?>">

            <div class="col-12 col-md-5">
                <label class="form-label">Category Name</label>
                <input type="text" name="category_name" class="form-control"
                       maxlength="100" required
                       placeholder="Enter category name"
                       value="<?php echo e($editCategory["category_name"] ?? ""); ?>">
            </div>

            <div class="col-12 col-md-5">
                <label class="form-label">Description</label>
                <input type="text" name="description" class="form-control"
                       placeholder="Enter category description"
                       value="<?php echo e($editCategory["description"] ?? ""); ?>">
            </div>

            <div class="col-12 col-md-2 d-flex align-items-end gap-2">

                <button type="submit" class="btn btn-primary-custom w-100">
                    <?php echo $editCategory ? "Update" : "Save Category"; ?>
                </button>

            </div>

            <?php if ($editCategory): ?>
                <div class="col-12">
                    <a href="categories.php" class="btn btn-light btn-sm">
                        Cancel Editing
                    </a>
                </div>
            <?php endif; ?>

        </form>

    </section>

    <section class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h2 class="section-heading mb-1">Category List</h2>
                <p class="page-subtitle">
                    Showing <?php echo count($categories); ?> of <?php echo $totalCategories; ?> categories
                </p>
            </div>
        </div>

        <form method="GET" class="row g-2 mb-4">

            <div class="col-12 col-md-9">
                <input type="search" name="search" class="form-control"
                       placeholder="Search category..."
                       value="<?php echo e($search); ?>">
            </div>

            <div class="col-6 col-md-2">
                <button type="submit" class="btn btn-primary-custom w-100">
                    Search
                </button>
            </div>

            <div class="col-6 col-md-1">
                <a href="categories.php" class="btn btn-light btn-sm w-100 py-2">
                    Reset
                </a>
            </div>

        </form>

        <div class="table-responsive">

            <table class="table">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($categories) > 0): ?>

                    <?php foreach ($categories as $index => $category): ?>

                        <tr>

                            <td><?php echo (($page - 1) * $limit) + $index + 1; ?></td>

                            <td>
                                <span class="category-name">
                                    <?php echo e($category["category_name"]); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo e($category["description"] ?: "No description"); ?>
                            </td>

                            <td>
                                <div class="d-flex gap-2">

                                    <a href="categories.php?edit=<?php echo e($category["id"]); ?>"
                                       class="action-btn edit-btn">
                                        Edit
                                    </a>

                                    <form method="POST" action="categories.php"
                                          onsubmit="return confirm('Are you sure you want to delete this category?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?php echo e($_SESSION["csrf_token"]); ?>">

                                        <input type="hidden" name="action" value="delete">

                                        <input type="hidden" name="category_id"
                                               value="<?php echo e($category["id"]); ?>">

                                        <button type="submit" class="action-btn delete-btn">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                No categories found. Add your first category.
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

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <li class="page-item <?php echo $page === $i ? "active" : ""; ?>">
                            <a class="page-link"
                               href="categories.php?search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>">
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

</body>
</html>
