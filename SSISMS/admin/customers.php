
<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$database = new Database();
$conn = $database->connect();

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "success";

$editCustomer = null;

$search = trim($_GET["search"] ?? "");

$limit = 10;
$page = isset($_GET["page"]) ? max(1, (int) $_GET["page"]) : 1;

// Add, Update and Delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST["action"] ?? "";

    try {

        if ($action === "add" || $action === "update") {

            $name = trim($_POST["name"] ?? "");
            $phone = trim($_POST["phone"] ?? "");
            $address = trim($_POST["address"] ?? "");

            $id = (int) ($_POST["customer_id"] ?? 0);

            if ($name === "" || strlen($name) > 100) {
                throw new Exception("Please enter a valid customer name (maximum 100 characters).");
            }

            if (strlen($phone) > 20) {
                throw new Exception("Phone number cannot exceed 20 characters.");
            }

            if (strlen($address) > 65535) {
                throw new Exception("Address is too long.");
            }

            if ($action === "add") {

                $query = "INSERT INTO customers (name, phone, address)
                          VALUES (:name, :phone, :address)";

                $stmt = $conn->prepare($query);

            } else {

                if ($id <= 0) {
                    throw new Exception("Invalid customer selected.");
                }

                $query = "UPDATE customers
                          SET name = :name,
                              phone = :phone,
                              address = :address
                          WHERE id = :id";

                $stmt = $conn->prepare($query);
                $stmt->bindValue(":id", $id, PDO::PARAM_INT);
            }

            $stmt->bindValue(":name", $name);
            $stmt->bindValue(":phone", $phone);
            $stmt->bindValue(":address", $address);
            $stmt->execute();

            $_SESSION["customer_message"] = $action === "add"
                ? "Customer added successfully!"
                : "Customer updated successfully!";

        } elseif ($action === "delete") {

            $id = (int) ($_POST["customer_id"] ?? 0);

            if ($id <= 0) {
                throw new Exception("Invalid customer selected.");
            }

            $stmt = $conn->prepare("
                DELETE FROM customers
                WHERE id = :id
            ");

            $stmt->bindValue(":id", $id, PDO::PARAM_INT);
            $stmt->execute();

            $_SESSION["customer_message"] = "Customer deleted successfully!";

        }

    } catch (PDOException $e) {

        if ($e->getCode() === "23000") {
            $_SESSION["customer_message"] =
                "This customer cannot be deleted because sales records are linked to this customer.";

            $_SESSION["customer_message_type"] = "error";

        } else {
            $_SESSION["customer_message"] =
                "Something went wrong. Please try again.";

            $_SESSION["customer_message_type"] = "error";
        }

    } catch (Exception $e) {

        $_SESSION["customer_message"] = $e->getMessage();
        $_SESSION["customer_message_type"] = "error";
    }

    header("Location: customers.php");
    exit;
}

// Display one-time messages
if (isset($_SESSION["customer_message"])) {
    $message = $_SESSION["customer_message"];
    $messageType = $_SESSION["customer_message_type"] ?? "success";

    unset($_SESSION["customer_message"]);
    unset($_SESSION["customer_message_type"]);
}

// Edit customer data
if (isset($_GET["edit"])) {

    $editId = (int) $_GET["edit"];

    $stmt = $conn->prepare("
        SELECT *
        FROM customers
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->bindValue(":id", $editId, PDO::PARAM_INT);
    $stmt->execute();

    $editCustomer = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Customer count
$countQuery = "
    SELECT COUNT(*)
    FROM customers
    WHERE name LIKE :search
       OR phone LIKE :search
";

$countStmt = $conn->prepare($countQuery);
$countStmt->bindValue(":search", "%" . $search . "%");
$countStmt->execute();

$totalCustomers = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalCustomers / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

// Customer list
$listQuery = "
    SELECT *
    FROM customers
    WHERE name LIKE :search
       OR phone LIKE :search
    ORDER BY id DESC
    LIMIT :limit OFFSET :offset
";

$listStmt = $conn->prepare($listQuery);

$listStmt->bindValue(":search", "%" . $search . "%");
$listStmt->bindValue(":limit", $limit, PDO::PARAM_INT);
$listStmt->bindValue(":offset", $offset, PDO::PARAM_INT);

$listStmt->execute();

$customers = $listStmt->fetchAll(PDO::FETCH_ASSOC);

// Total customer statistics
$totalAllCustomers = (int) $conn->query("
    SELECT COUNT(*) FROM customers
")->fetchColumn();

function customerPageUrl($pageNumber)
{
    $query = $_GET;
    $query["page"] = $pageNumber;

    return "customers.php?" . http_build_query($query);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Management | SSISMS</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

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

        .stat-card,
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 24px;
            border: 1px solid #ECECF4;
            box-shadow: 0 4px 15px rgba(37, 43, 72, 0.04);
        }

        .stat-card {
            height: 100%;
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
            margin-top: 25px;
        }

        .section-title {
            font-size: 17px;
            font-weight: 800;
            margin-bottom: 20px;
        }

        .form-label {
            font-size: 12px;
            font-weight: 700;
            color: #454A65;
        }

        .form-control {
            border: 1px solid #E3E4ED;
            border-radius: 9px;
            padding: 11px 13px;
            font-size: 13px;
        }

        .form-control:focus {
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

        .btn-orange {
            background: #F3A65A;
            color: #252B48;
            border: none;
            border-radius: 9px;
            padding: 11px 19px;
            font-size: 13px;
            font-weight: 700;
        }

        .btn-orange:hover {
            background: #E89543;
            color: #252B48;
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

        .customer-name {
            font-weight: 700;
            color: #252B48;
        }

        .action-btn {
            border: none;
            padding: 7px 11px;
            border-radius: 7px;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
        }

        .edit-btn {
            background: #F0EEFF;
            color: #6558D3;
        }

        .delete-btn {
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
    <a href="inventory.php">▥ Inventory</a>
    <a href="pos.php">▧ POS & Sales</a>
    <a href="customers.php" class="active">♙ Customers</a>
    <a href="credit_ledger.php">৳ Credit Ledger</a>

    <div class="menu-label">BUSINESS</div>

    <a href="reports.php">▤ Reports</a>
    <a href="../profile.php">⚙ Profile</a>

    <a href="../logout.php" class="logout">↪ Logout</a>

</aside>

<main class="main">

    <h1 class="page-title">Customer Management</h1>

    <p class="subtitle">
        Manage your shop customers and maintain their contact information.
    </p>

    <?php if ($message !== ""): ?>

        <div class="alert <?= $messageType === "success" ? "alert-success" : "alert-danger" ?> alert-dismissible fade show">

            <?= htmlspecialchars($message) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <div class="row g-3">

        <div class="col-md-6 col-xl-4">

            <div class="stat-card">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <div class="stat-label">Total Customers</div>

                        <div class="stat-number">
                            <?= $totalAllCustomers ?>
                        </div>
                    </div>

                    <div class="stat-icon">♙</div>

                </div>

            </div>

        </div>

    </div>

    <div class="content-card">

        <h2 class="section-title">
            <?= $editCustomer ? "Update Customer" : "Add New Customer" ?>
        </h2>

        <form method="POST" action="customers.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $editCustomer ? "update" : "add" ?>"
            >

            <?php if ($editCustomer): ?>

                <input
                    type="hidden"
                    name="customer_id"
                    value="<?= (int) $editCustomer["id"] ?>"
                >

            <?php endif; ?>

            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">Customer Name *</label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        placeholder="Enter customer name"
                        maxlength="100"
                        value="<?= htmlspecialchars($editCustomer["name"] ?? "") ?>"
                        required
                    >

                </div>

                <div class="col-md-6">

                    <label class="form-label">Phone Number</label>

                    <input
                        type="text"
                        name="phone"
                        class="form-control"
                        placeholder="Enter phone number"
                        maxlength="20"
                        value="<?= htmlspecialchars($editCustomer["phone"] ?? "") ?>"
                    >

                </div>

                <div class="col-12">

                    <label class="form-label">Address</label>

                    <textarea
                        name="address"
                        class="form-control"
                        rows="3"
                        placeholder="Enter customer address"
                    ><?= htmlspecialchars($editCustomer["address"] ?? "") ?></textarea>

                </div>

                <div class="col-12 d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn-purple">

                        <?= $editCustomer ? "Update Customer" : "Save Customer" ?>

                    </button>

                    <?php if ($editCustomer): ?>

                        <a href="customers.php" class="btn-light-custom">
                            Cancel Edit
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </form>

    </div>

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <h2 class="section-title mb-0">Customer List</h2>

            <span class="small text-secondary">
                Showing <?= count($customers) ?> of <?= $totalCustomers ?> customers
            </span>

        </div>

        <form method="GET" action="customers.php" class="mb-4">

            <div class="row g-2">

                <div class="col-md-9">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search by customer name or phone..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                </div>

                <div class="col-md-3 d-flex gap-2">

                    <button type="submit" class="btn-purple flex-fill">
                        Search
                    </button>

                    <a href="customers.php" class="btn-light-custom">
                        Reset
                    </a>

                </div>

            </div>

        </form>

        <div class="table-responsive">

            <table class="table">

                <thead>

                    <tr>
                        <th>#</th>
                        <th>Customer Name</th>
                        <th>Phone Number</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (count($customers) > 0): ?>

                        <?php foreach ($customers as $index => $customer): ?>

                            <tr>

                                <td>
                                    <?= $offset + $index + 1 ?>
                                </td>

                                <td class="customer-name">
                                    <?= htmlspecialchars($customer["name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($customer["phone"] ?? "") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($customer["address"] ?? "") ?>
                                </td>

                                <td>

                                    <div class="d-flex gap-2">

                                        <a
                                            href="customers.php?edit=<?= (int) $customer["id"] ?>"
                                            class="action-btn edit-btn"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="customers.php"
                                            onsubmit="return confirm('Are you sure you want to delete this customer?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="customer_id"
                                                value="<?= (int) $customer["id"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="action-btn delete-btn"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="5">

                                <div class="empty-state">

                                    <div style="font-size:35px;margin-bottom:10px;">
                                        ♙
                                    </div>

                                    <strong>No customers found.</strong>

                                    <p class="small mb-0 mt-2">
                                        Add your first customer to get started.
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

                            <a
                                class="page-link"
                                href="<?= htmlspecialchars(customerPageUrl($page - 1)) ?>"
                            >
                                Previous
                            </a>

                        </li>

                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <li class="page-item <?= $page === $i ? "active" : "" ?>">

                            <a
                                class="page-link"
                                href="<?= htmlspecialchars(customerPageUrl($i)) ?>"
                            >
                                <?= $i ?>
                            </a>

                        </li>

                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>

                        <li class="page-item">

                            <a
                                class="page-link"
                                href="<?= htmlspecialchars(customerPageUrl($page + 1)) ?>"
                            >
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
