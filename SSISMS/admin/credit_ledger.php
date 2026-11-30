
<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

$database = new Database();
$conn = $database->connect();

$message = "";
$error = "";

/* CSRF Token */

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* Record Payment */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $saleId = (int)($_POST["sale_id"] ?? 0);
    $amount = (float)($_POST["amount_paid"] ?? 0);
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $error = "Invalid request. Please try again.";

    } elseif ($saleId <= 0 || $amount <= 0) {

        $error = "Please enter a valid payment amount.";

    } else {

        try {

            $conn->beginTransaction();

            /* Lock Sale Record */

            $stmt = $conn->prepare("
                SELECT id, final_amount
                FROM sales
                WHERE id = :sale_id
                FOR UPDATE
            ");

            $stmt->execute([
                "sale_id" => $saleId
            ]);

            $sale = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$sale) {
                throw new Exception("Sale not found.");
            }

            /* Calculate Already Paid Amount */

            $stmt = $conn->prepare("
                SELECT COALESCE(SUM(amount_paid), 0)
                FROM credit_payments
                WHERE sale_id = :sale_id
            ");

            $stmt->execute([
                "sale_id" => $saleId
            ]);

            $paid = (float)$stmt->fetchColumn();

            $totalAmount = (float)$sale["final_amount"];
            $due = $totalAmount - $paid;

            if ($due <= 0) {
                throw new Exception("This invoice is already fully paid.");
            }

            if ($amount > $due) {
                throw new Exception(
                    "Payment cannot exceed the outstanding balance of ৳"
                    . number_format($due, 2)
                );
            }

            /* Save Payment */

            $stmt = $conn->prepare("
                INSERT INTO credit_payments
                (sale_id, amount_paid, payment_date)
                VALUES
                (:sale_id, :amount, CURRENT_TIMESTAMP)
            ");

            $stmt->execute([
                "sale_id" => $saleId,
                "amount" => $amount
            ]);

            $conn->commit();

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            header("Location: credit_ledger.php?payment=success");
            exit;

        } catch (Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

/* Success Message */

if (isset($_GET["payment"]) && $_GET["payment"] === "success") {
    $message = "Payment recorded successfully!";
}

/* Search and Pagination */

$search = trim($_GET["search"] ?? "");

$page = max(1, (int)($_GET["page"] ?? 1));

$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
$params = [];

if ($search !== "") {

    $where = "
        WHERE CAST(s.id AS CHAR) LIKE :search
        OR c.name LIKE :search
        OR c.phone LIKE :search
    ";

    $params["search"] = "%" . $search . "%";
}

/* Summary */

$summaryQuery = $conn->query("
    SELECT

        COALESCE(SUM(s.final_amount), 0) AS total_sales,

        COALESCE(
            SUM(COALESCE(p.paid, 0)), 0
        ) AS total_paid,

        COALESCE(
            SUM(s.final_amount - COALESCE(p.paid, 0)), 0
        ) AS total_due

    FROM sales s

    LEFT JOIN (
        SELECT
            sale_id,
            SUM(amount_paid) AS paid
        FROM credit_payments
        GROUP BY sale_id
    ) p ON p.sale_id = s.id
");

$summary = $summaryQuery->fetch(PDO::FETCH_ASSOC);

/* Total Records */

$countQuery = $conn->prepare("
    SELECT COUNT(*)

    FROM sales s

    LEFT JOIN customers c
        ON c.id = s.customer_id

    $where
");

$countQuery->execute($params);

$totalRecords = (int)$countQuery->fetchColumn();

$totalPages = max(1, (int)ceil($totalRecords / $limit));

/* Sales Records */

$query = "
    SELECT

        s.id,
        s.final_amount,
        s.sale_date,

        COALESCE(c.name, 'Walk-in Customer') AS customer_name,

        COALESCE(c.phone, '-') AS phone,

        COALESCE(p.paid, 0) AS paid,

        (
            s.final_amount - COALESCE(p.paid, 0)
        ) AS due

    FROM sales s

    LEFT JOIN customers c
        ON c.id = s.customer_id

    LEFT JOIN (
        SELECT
            sale_id,
            SUM(amount_paid) AS paid
        FROM credit_payments
        GROUP BY sale_id
    ) p ON p.sale_id = s.id

    $where

    ORDER BY s.id DESC

    LIMIT $limit OFFSET $offset
";

$stmt = $conn->prepare($query);
$stmt->execute($params);

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Recent Payment History */

$historyQuery = $conn->query("
    SELECT

        cp.id,
        cp.sale_id,
        cp.amount_paid,
        cp.payment_date,

        COALESCE(c.name, 'Walk-in Customer') AS customer_name

    FROM credit_payments cp

    INNER JOIN sales s
        ON s.id = cp.sale_id

    LEFT JOIN customers c
        ON c.id = s.customer_id

    ORDER BY cp.id DESC

    LIMIT 10
");

$payments = $historyQuery->fetchAll(PDO::FETCH_ASSOC);

/* Currency Format */

function money($amount)
{
    return "৳" . number_format((float)$amount, 2);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Credit Ledger | SSISMS</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet"
>

<style>

body {
    background: #F4F5FA;
    color: #252B48;
    font-family: Arial, sans-serif;
}

.sidebar {
    background: #252B48;
    min-height: 100vh;
    padding: 25px 15px;
}

.sidebar h4 {
    color: white;
    font-weight: bold;
    margin-bottom: 30px;
}

.sidebar h4 span {
    color: #F3A65A;
}

.sidebar a {
    display: block;
    color: #D9D9EA;
    text-decoration: none;
    padding: 12px;
    border-radius: 9px;
    margin-bottom: 5px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #6558D3;
    color: white;
}

.main-content {
    padding: 30px;
}

.page-title {
    font-weight: bold;
}

.stat-card {
    background: white;
    border-radius: 15px;
    padding: 22px;
    box-shadow: 0 4px 15px rgba(37,43,72,.06);
    height: 100%;
}

.stat-card h3 {
    color: #6558D3;
    font-weight: bold;
}

.panel {
    background: white;
    border-radius: 15px;
    padding: 22px;
    box-shadow: 0 4px 15px rgba(37,43,72,.06);
}

.btn-purple {
    background: #6558D3;
    color: white;
}

.btn-purple:hover {
    background: #5145B8;
    color: white;
}

.table th {
    background: #F4F5FA;
    color: #252B48;
    white-space: nowrap;
}

@media(max-width:767px) {

    .sidebar {
        min-height: auto;
    }

    .main-content {
        padding: 18px;
    }

}

</style>

</head>

<body>

<div class="container-fluid">

<div class="row">

<!-- Sidebar -->

<aside class="col-md-2 sidebar">

<h4>SSI<span>SMS</span></h4>

<small class="text-white-50">MAIN MENU</small>

<a href="../index.php">▦ Dashboard</a>

<hr class="border-secondary">

<small class="text-white-50">MANAGEMENT</small>

<a href="products.php">▣ Products</a>

<a href="categories.php">▤ Categories</a>

<a href="inventory.php">▥ Inventory</a>

<a href="pos.php">▧ POS & Sales</a>

<a href="customers.php">♙ Customers</a>

<a href="credit_ledger.php" class="active">৳ Credit Ledger</a>

<hr class="border-secondary">

<small class="text-white-50">BUSINESS</small>

<a href="reports.php">▤ Reports</a>

<a href="../profile.php">⚙ Profile</a>

<a href="../logout.php">↪ Logout</a>

</aside>

<!-- Main Content -->

<main class="col-md-10 main-content">

<div class="mb-4">

<h2 class="page-title">Credit Ledger</h2>

<p class="text-secondary">
Track sales payments and outstanding balances.
</p>

</div>

<!-- Alerts -->

<?php if ($message): ?>

<div class="alert alert-success">
<?= htmlspecialchars($message) ?>
</div>

<?php endif; ?>

<?php if ($error): ?>

<div class="alert alert-danger">
<?= htmlspecialchars($error) ?>
</div>

<?php endif; ?>

<!-- Summary Cards -->

<div class="row g-3 mb-4">

<div class="col-md-4">

<div class="stat-card">

<p class="text-secondary mb-1">
Total Sales Amount
</p>

<h3>
<?= money($summary["total_sales"]) ?>
</h3>

</div>

</div>

<div class="col-md-4">

<div class="stat-card">

<p class="text-secondary mb-1">
Total Payments Received
</p>

<h3>
<?= money($summary["total_paid"]) ?>
</h3>

</div>

</div>

<div class="col-md-4">

<div class="stat-card">

<p class="text-secondary mb-1">
Outstanding Balance
</p>

<h3>
<?= money($summary["total_due"]) ?>
</h3>

</div>

</div>

</div>

<!-- Sales Table -->

<div class="panel mb-4">

<h5 class="fw-bold mb-3">
Sales Credit & Payment Records
</h5>

<form method="GET" class="row g-2 mb-3">

<div class="col-md-5">

<input
type="text"
name="search"
class="form-control"
placeholder="Search invoice, customer or phone"
value="<?= htmlspecialchars($search) ?>"
>

</div>

<div class="col-auto">

<button type="submit" class="btn btn-purple">
Search
</button>

<a href="credit_ledger.php" class="btn btn-outline-secondary">
Reset
</a>

</div>

</form>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead>

<tr>

<th>Invoice ID</th>

<th>Customer</th>

<th>Phone</th>

<th>Total Amount</th>

<th>Paid</th>

<th>Due</th>

<th>Action</th>

</tr>

</thead>

<tbody>

<?php if (count($sales) > 0): ?>

<?php foreach ($sales as $sale): ?>

<tr>

<td>
#<?= (int)$sale["id"] ?>
</td>

<td>
<?= htmlspecialchars($sale["customer_name"]) ?>
</td>

<td>
<?= htmlspecialchars($sale["phone"]) ?>
</td>

<td>
<?= money($sale["final_amount"]) ?>
</td>

<td>
<?= money($sale["paid"]) ?>
</td>

<td>

<strong class="<?= $sale["due"] > 0 ? 'text-danger' : 'text-success' ?>">

<?= money($sale["due"]) ?>

</strong>

</td>

<td>

<?php if ($sale["due"] > 0): ?>

<button
type="button"
class="btn btn-sm btn-purple"
data-bs-toggle="modal"
data-bs-target="#paymentModal"
data-sale-id="<?= (int)$sale["id"] ?>"
data-due="<?= htmlspecialchars((string)$sale["due"]) ?>"
>

Add Payment

</button>

<?php else: ?>

<span class="badge bg-success">
Paid
</span>

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="7" class="text-center text-secondary py-4">

No sales records found.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

<!-- Pagination -->

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

<small class="text-secondary">

Page <?= $page ?> of <?= $totalPages ?>

</small>

<div>

<?php if ($page > 1): ?>

<a
class="btn btn-sm btn-outline-secondary"
href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>"
>

Previous

</a>

<?php endif; ?>

<?php if ($page < $totalPages): ?>

<a
class="btn btn-sm btn-outline-secondary"
href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>"
>

Next

</a>

<?php endif; ?>

</div>

</div>

</div>

<!-- Payment History -->

<div class="panel">

<h5 class="fw-bold mb-3">
Recent Payment History
</h5>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead>

<tr>

<th>Payment ID</th>

<th>Invoice ID</th>

<th>Customer</th>

<th>Amount Paid</th>

<th>Payment Date</th>

</tr>

</thead>

<tbody>

<?php if (count($payments) > 0): ?>

<?php foreach ($payments as $payment): ?>

<tr>

<td>
#<?= (int)$payment["id"] ?>
</td>

<td>
#<?= (int)$payment["sale_id"] ?>
</td>

<td>
<?= htmlspecialchars($payment["customer_name"]) ?>
</td>

<td class="text-success fw-bold">

<?= money($payment["amount_paid"]) ?>

</td>

<td>
<?= htmlspecialchars($payment["payment_date"]) ?>
</td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>

<td colspan="5" class="text-center text-secondary py-3">

No payment history available.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</main>

</div>

</div>

<!-- Payment Modal -->

<div class="modal fade" id="paymentModal" tabindex="-1">

<div class="modal-dialog">

<div class="modal-content">

<form method="POST">

<div class="modal-header">

<h5 class="modal-title">
Record Customer Payment
</h5>

<button
type="button"
class="btn-close"
data-bs-dismiss="modal"
></button>

</div>

<div class="modal-body">

<input
type="hidden"
name="csrf_token"
value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
>

<input
type="hidden"
name="sale_id"
id="paymentSaleId"
>

<label class="form-label">
Outstanding Balance
</label>

<input
type="text"
id="outstandingDue"
class="form-control mb-3"
readonly
>

<label class="form-label">
Payment Amount (৳)
</label>

<input
type="number"
name="amount_paid"
class="form-control"
min="0.01"
step="0.01"
required
>

</div>

<div class="modal-footer">

<button
type="button"
class="btn btn-secondary"
data-bs-dismiss="modal"
>

Cancel

</button>

<button type="submit" class="btn btn-purple">

Save Payment

</button>

</div>

</form>

</div>

</div>

</div>

<!-- JavaScript -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const paymentModal = document.getElementById("paymentModal");

paymentModal.addEventListener("show.bs.modal", function(event) {

    const button = event.relatedTarget;

    const saleId = button.getAttribute("data-sale-id");

    const due = button.getAttribute("data-due");

    document.getElementById("paymentSaleId").value = saleId;

    document.getElementById("outstandingDue").value =
        "৳" + Number(due).toFixed(2);

});

</script>

</body>

</html>
