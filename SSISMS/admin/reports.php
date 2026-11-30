<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

/* Date Filter */
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-01');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-m-d');
}

if ($startDate > $endDate) {
    $temp = $startDate;
    $startDate = $endDate;
    $endDate = $temp;
}

/* Sales Report Query */
$salesQuery = "
    SELECT
        s.id,
        s.sale_date,
        s.final_amount,
        COALESCE(SUM(si.quantity), 0) AS total_items,
        COALESCE(SUM(
            si.quantity * (p.selling_price - p.purchase_price)
        ), 0) AS estimated_profit,
        COALESCE(c.name, 'Walk-in Customer') AS customer_name,
        COALESCE(u.name, 'N/A') AS staff_name
    FROM sales s
    LEFT JOIN sale_items si ON s.id = si.sale_id
    LEFT JOIN products p ON si.product_id = p.id
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN users u ON s.user_id = u.id
    WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
    GROUP BY
        s.id,
        s.sale_date,
        s.final_amount,
        c.name,
        u.name
    ORDER BY s.sale_date DESC
";

$stmt = $db->prepare($salesQuery);
$stmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Summary Query */
$summaryQuery = "
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(SUM(final_amount), 0) AS total_sales
    FROM sales
    WHERE DATE(sale_date) BETWEEN :start_date AND :end_date
";

$stmt = $db->prepare($summaryQuery);
$stmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$summary = $stmt->fetch(PDO::FETCH_ASSOC);

/* Estimated Profit Summary */
$profitQuery = "
    SELECT COALESCE(SUM(
        si.quantity * (p.selling_price - p.purchase_price)
    ), 0)
    FROM sales s
    LEFT JOIN sale_items si ON s.id = si.sale_id
    LEFT JOIN products p ON si.product_id = p.id
    WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
";

$stmt = $db->prepare($profitQuery);
$stmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$summary['estimated_profit'] = $stmt->fetchColumn();

/* Money Format */
function money($amount)
{
    return '৳' . number_format((float)$amount, 2);
}

/* CSV Export */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    // Clear all output buffers to prevent HTML or extra characters in CSV
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Prevent PHP warnings from appearing inside the downloaded CSV
    ini_set('display_errors', '0');

    header('Content-Type: text/csv; charset=UTF-8');
    header(
        'Content-Disposition: attachment; filename="SSISMS_Sales_Report_' .
        $startDate . '_to_' . $endDate . '.csv"'
    );
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // Add UTF-8 BOM only once for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");

    // CSV Header: exactly 7 columns
    fputcsv($output, [
        'Invoice',
        'Date',
        'Customer',
        'Staff',
        'Items',
        'Total Sales',
        'Estimated Profit'
    ], ',', '"', '');

    // Export each invoice once
    foreach ($sales as $sale) {

        fputcsv($output, [
            $sale['id'],
            $sale['sale_date'],
            $sale['customer_name'],
            $sale['staff_name'],
            $sale['total_items'],
            number_format((float)$sale['final_amount'], 2, '.', ''),
            number_format((float)$sale['estimated_profit'], 2, '.', '')
        ], ',', '"', '');
    }

    fclose($output);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | SSISMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --navy: #252B48;
            --purple: #6558D3;
            --orange: #F3A65A;
            --light: #F4F5FA;
        }

        body {
            background: var(--light);
            font-family: Arial, sans-serif;
            color: var(--navy);
        }

        .sidebar {
            background: var(--navy);
            min-height: 100vh;
            color: white;
            padding: 25px 16px;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            margin-bottom: 35px;
        }

        .brand span {
            color: #F3A65A;
        }

        .menu-title {
            color: #b9b8d6;
            font-size: 11px;
            font-weight: bold;
            margin: 22px 10px 10px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            color: #e5e4f1;
            text-decoration: none;
            padding: 11px 13px;
            border-radius: 9px;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: var(--purple);
            color: white;
        }

        .main-content {
            padding: 30px;
        }

        .page-title {
            font-size: 27px;
            font-weight: bold;
        }

        .subtitle {
            color: #777;
            font-size: 14px;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 3px 15px rgba(37,43,72,.06);
            height: 100%;
        }

        .stat-label {
            color: #777;
            font-size: 13px;
        }

        .stat-value {
            font-size: 25px;
            font-weight: bold;
            margin-top: 10px;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            background: #eeeaff;
            color: var(--purple);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .report-card {
            background: white;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 3px 15px rgba(37,43,72,.06);
            margin-top: 25px;
        }

        .form-control {
            border-radius: 8px;
            padding: 10px;
        }

        .btn-purple {
            background: var(--purple);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
        }

        .btn-purple:hover {
            background: #5144bd;
            color: white;
        }

        .btn-orange {
            background: var(--orange);
            color: var(--navy);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: bold;
        }

        .btn-csv {
            background: #198754;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: bold;
            text-decoration: none;
        }

        .btn-csv:hover {
            background: #146c43;
            color: white;
        }

        .table th {
            background: #f1efff;
            color: var(--navy);
            font-size: 13px;
            white-space: nowrap;
        }

        .table td {
            font-size: 13px;
            vertical-align: middle;
        }

        .badge-profit {
            background: #e5f7ed;
            color: #16834b;
            padding: 6px 10px;
            border-radius: 20px;
        }

        .footer {
            text-align: center;
            color: #888;
            font-size: 12px;
            margin-top: 35px;
        }

        @media(max-width: 768px) {
            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 18px;
            }
        }

        @media print {
            .sidebar,
            .filter-card,
            .no-print,
            .footer {
                display: none !important;
            }

            .main-content {
                width: 100%;
                padding: 0;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>

<div class="container-fluid">
    <div class="row">

        <aside class="col-md-2 sidebar">

            <div class="brand">SSI<span>SMS</span></div>

            <div class="menu-title">MAIN MENU</div>
            <a href="../index.php">▦ Dashboard</a>

            <div class="menu-title">MANAGEMENT</div>
            <a href="products.php">▣ Products</a>
            <a href="categories.php">▤ Categories</a>
            <a href="inventory.php">▥ Inventory</a>
            <a href="pos.php">▧ POS & Sales</a>
            <a href="customers.php">♙ Customers</a>
            <a href="credit_ledger.php">৳ Credit Ledger</a>

            <div class="menu-title">BUSINESS</div>
            <a href="reports.php" class="active">▤ Reports</a>
            <a href="../profile.php">⚙ Profile</a>
            <a href="../logout.php">↪ Logout</a>

        </aside>

        <main class="col-md-10 main-content">

            <h2 class="page-title">Sales & Profit Reports</h2>

            <p class="subtitle">
                Monitor sales performance and estimated profit.
            </p>

            <!-- Date Filter -->
            <div class="report-card filter-card">

                <h5 class="fw-bold mb-3">Filter Report</h5>

                <form method="GET" class="row g-3 align-items-end">

                    <div class="col-md-4">
                        <label class="form-label">Start Date</label>

                        <input
                            type="date"
                            name="start_date"
                            class="form-control"
                            value="<?= htmlspecialchars($startDate) ?>"
                            required
                        >
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">End Date</label>

                        <input
                            type="date"
                            name="end_date"
                            class="form-control"
                            value="<?= htmlspecialchars($endDate) ?>"
                            required
                        >
                    </div>

                    <div class="col-md-4">

                        <button type="submit" class="btn-purple">
                            Generate Report
                        </button>

                        <a href="reports.php" class="btn btn-light border">
                            Reset
                        </a>

                    </div>

                </form>

            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mt-2">

                <div class="col-md-4">
                    <div class="stat-card">

                        <div class="stat-icon">৳</div>

                        <div class="stat-label mt-3">
                            Total Sales
                        </div>

                        <div class="stat-value">
                            <?= money($summary['total_sales']) ?>
                        </div>

                    </div>
                </div>

                <div class="col-md-4">
                    <div class="stat-card">

                        <div class="stat-icon">↗</div>

                        <div class="stat-label mt-3">
                            Estimated Profit
                        </div>

                        <div class="stat-value">
                            <?= money($summary['estimated_profit']) ?>
                        </div>

                    </div>
                </div>

                <div class="col-md-4">
                    <div class="stat-card">

                        <div class="stat-icon">▤</div>

                        <div class="stat-label mt-3">
                            Total Transactions
                        </div>

                        <div class="stat-value">
                            <?= (int)$summary['total_transactions'] ?>
                        </div>

                    </div>
                </div>

            </div>

            <!-- Sales Report -->
            <div class="report-card">

                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Sales Report
                        </h5>

                        <small class="text-muted">
                            <?= htmlspecialchars($startDate) ?>
                            to
                            <?= htmlspecialchars($endDate) ?>
                        </small>

                    </div>

                    <div class="d-flex gap-2 flex-wrap no-print">

                        <a
                            href="reports.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>&export=csv"
                            class="btn-csv"
                        >
                            ↓ Export CSV
                        </a>

                        <button
                            onclick="window.print()"
                            class="btn-orange"
                        >
                            Print Report
                        </button>

                    </div>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Staff</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Profit*</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($sales) > 0): ?>

                            <?php foreach ($sales as $sale): ?>

                                <tr>

                                    <td>
                                        #<?= (int)$sale['id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($sale['sale_date']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($sale['customer_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($sale['staff_name']) ?>
                                    </td>

                                    <td>
                                        <?= (int)$sale['total_items'] ?>
                                    </td>

                                    <td class="fw-bold">
                                        <?= money($sale['final_amount']) ?>
                                    </td>

                                    <td>
                                        <span class="badge-profit">
                                            <?= money($sale['estimated_profit']) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    No sales records found for this date range.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <small class="text-muted">
                    * Profit is estimated using current product purchase and selling prices.
                    Historical purchase prices are not stored in the sale_items table.
                </small>

            </div>

            <div class="footer">
                © 2026 SSISMS. All rights reserved.<br>
                Small Shop Inventory & Sales Management System
            </div>

        </main>

    </div>
</div>

</body>
</html>
