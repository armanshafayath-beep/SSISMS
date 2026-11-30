
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$database = new Database();
$db = $database->connect();

$totalProducts = 0;
$totalCategories = 0;
$totalCustomers = 0;
$totalSales = 0;

$inStock = 0;
$lowStock = 0;
$outOfStock = 0;

try {
    $totalProducts = (int) $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $totalCategories = (int) $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    $totalCustomers = (int) $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $totalSales = (int) $db->query("SELECT COUNT(*) FROM sales")->fetchColumn();

    $stockQuery = "
        SELECT
            SUM(CASE WHEN quantity > low_stock_limit THEN 1 ELSE 0 END) AS in_stock,
            SUM(CASE WHEN quantity > 0 AND quantity <= low_stock_limit THEN 1 ELSE 0 END) AS low_stock,
            SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock
        FROM products
    ";

    $stockData = $db->query($stockQuery)->fetch(PDO::FETCH_ASSOC);

    $inStock = (int) ($stockData["in_stock"] ?? 0);
    $lowStock = (int) ($stockData["low_stock"] ?? 0);
    $outOfStock = (int) ($stockData["out_of_stock"] ?? 0);

} catch (PDOException $e) {
    // Keep dashboard statistics at zero if data is unavailable.
}

$name = htmlspecialchars($_SESSION["user_name"] ?? "User", ENT_QUOTES, "UTF-8");
$role = htmlspecialchars($_SESSION["user_role"] ?? "staff", ENT_QUOTES, "UTF-8");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | SSISMS</title>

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

        /* Sidebar */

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
            letter-spacing: -1px;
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
            box-shadow: 0 5px 15px rgba(101, 88, 211, 0.25);
        }

        .nav-icon {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 25px;
        }

        /* Main content */

        .main-content {
            margin-left: 255px;
            padding: 32px 38px;
            min-height: 100vh;
        }

        .topbar {
            background: var(--white);
            padding: 19px 25px;
            border: 1px solid var(--border);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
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

        .user-area {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--purple-light);
            color: var(--purple);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            font-weight: 800;
        }

        .user-name {
            font-size: 13px;
            font-weight: 700;
            color: var(--navy);
        }

        .user-role {
            font-size: 11px;
            color: var(--muted);
            text-transform: capitalize;
        }

        /* Hero */

        .hero {
            position: relative;
            overflow: hidden;
            background: linear-gradient(115deg, #252B48, #5147A8);
            color: white;
            padding: 37px;
            border-radius: 17px;
            margin-top: 26px;
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 240px;
            height: 240px;
            border: 45px solid rgba(255,255,255,0.06);
            border-radius: 50%;
            right: -55px;
            top: -85px;
        }

        .hero-tag {
            display: inline-block;
            background: rgba(243,166,90,0.18);
            color: #FFD09B;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 16px;
        }

        .hero h2 {
            font-size: 29px;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .hero p {
            color: #D7D8EA;
            font-size: 13px;
            line-height: 1.8;
            max-width: 540px;
            margin-bottom: 0;
        }

        /* Section headings */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 32px 0 17px;
        }

        .section-heading h3 {
            font-size: 17px;
            font-weight: 800;
            color: var(--navy);
            margin: 0;
        }

        .section-heading span {
            font-size: 11px;
            color: var(--muted);
        }

        /* Statistics */

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 21px;
            height: 100%;
            transition: 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(37,43,72,0.07);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .purple-icon {
            background: var(--purple-light);
            color: var(--purple);
        }

        .orange-icon {
            background: #FFF2E4;
            color: #D88937;
        }

        .stat-label {
            font-size: 12px;
            color: var(--muted);
            margin-top: 19px;
        }

        .stat-number {
            font-size: 29px;
            font-weight: 800;
            color: var(--navy);
            margin-top: 5px;
        }

        .module-number {
            font-size: 10px;
            font-weight: 700;
            color: var(--purple);
            background: var(--purple-light);
            padding: 5px 9px;
            border-radius: 20px;
        }

        /* Stock chart */

        .chart-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 25px;
            height: 100%;
        }

        .chart-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 22px;
        }

        .chart-heading h4 {
            font-size: 15px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 6px;
        }

        .chart-heading p {
            color: var(--muted);
            font-size: 11px;
            margin: 0;
        }

        .chart-label {
            background: #F1EFFF;
            color: var(--purple);
            padding: 7px 10px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .chart-container {
            position: relative;
            height: 255px;
            width: 100%;
        }

        .stock-summary {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 18px;
        }

        .stock-item {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 11px;
            color: var(--muted);
        }

        .stock-dot {
            width: 9px;
            height: 9px;
            border-radius: 3px;
        }

        /* Module cards */

        .module-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px;
            height: 100%;
            transition: 0.2s;
        }

        .module-card:hover {
            transform: translateY(-3px);
            border-color: #D5D0FF;
            box-shadow: 0 10px 25px rgba(37,43,72,0.06);
        }

        .module-card h5 {
            font-size: 14px;
            font-weight: 700;
            color: var(--navy);
            margin: 15px 0 7px;
        }

        .module-card p {
            font-size: 11px;
            color: var(--muted);
            line-height: 1.7;
            margin: 0;
        }

        .footer {
            text-align: center;
            color: #A0A5B5;
            font-size: 10px;
            margin-top: 45px;
            padding-bottom: 15px;
        }

        /* Responsive */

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

            .hero {
                padding: 26px;
            }

            .hero h2 {
                font-size: 23px;
            }

            .chart-container {
                height: 220px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">SSI<span>SMS</span></div>

    <div class="sidebar-label">MAIN MENU</div>

    <a href="index.php" class="nav-link active">
        <span class="nav-icon">▦</span> Dashboard
    </a>

    <div class="sidebar-label">MANAGEMENT</div>

    <a href="admin/products.php" class="nav-link">
        <span class="nav-icon">▣</span> Products
    </a>

    <a href="admin/categories.php" class="nav-link">
        <span class="nav-icon">▤</span> Categories
    </a>

    <a href="admin/inventory.php" class="nav-link">
        <span class="nav-icon">▥</span> Inventory
    </a>

    <a href="admin/pos.php" class="nav-link">
        <span class="nav-icon">▧</span> POS & Sales
    </a>

    <a href="admin/customers.php" class="nav-link">
        <span class="nav-icon">♙</span> Customers
    </a>

    <a href="admin/credit_ledger.php" class="nav-link">
        <span class="nav-icon">৳</span> Credit Ledger
    </a>

    <div class="sidebar-label">BUSINESS</div>

    <a href="admin/reports.php" class="nav-link">
        <span class="nav-icon">▤</span> Reports
    </a>

    <a href="profile.php" class="nav-link">
        <span class="nav-icon">⚙</span> Profile
    </a>

    <div class="sidebar-bottom">
        <a href="logout.php" class="nav-link">
            <span class="nav-icon">↪</span> Logout
        </a>
    </div>

</aside>

<main class="main-content">

    <header class="topbar">

        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">
                Welcome back, <?php echo $name; ?>. Here's your shop overview.
            </p>
        </div>

        <div class="user-area">

            <div class="user-avatar">
                <?php echo strtoupper(substr($name, 0, 1)); ?>
            </div>

            <div>
                <div class="user-name"><?php echo $name; ?></div>
                <div class="user-role"><?php echo $role; ?> Account</div>
            </div>

        </div>

    </header>

    <section class="hero">

        <div class="hero-tag">YOUR BUSINESS WORKSPACE</div>

        <h2>Run Your Shop Smarter.</h2>

        <p>
            Manage products, monitor inventory, process sales
            and keep your business organized from one place.
            Everything your shop needs, all in one workspace.
        </p>

    </section>

    <div class="section-heading">
        <h3>Business Overview</h3>
        <span>Live database summary</span>
    </div>

    <div class="row g-3">

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon purple-icon">▣</div>
                    <span class="module-number">PRODUCTS</span>
                </div>
                <div class="stat-label">Total Products</div>
                <div class="stat-number"><?php echo $totalProducts; ?></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon orange-icon">▤</div>
                    <span class="module-number">GROUPS</span>
                </div>
                <div class="stat-label">Categories</div>
                <div class="stat-number"><?php echo $totalCategories; ?></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon purple-icon">♙</div>
                    <span class="module-number">PEOPLE</span>
                </div>
                <div class="stat-label">Total Customers</div>
                <div class="stat-number"><?php echo $totalCustomers; ?></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon orange-icon">৳</div>
                    <span class="module-number">ORDERS</span>
                </div>
                <div class="stat-label">Total Sales</div>
                <div class="stat-number"><?php echo $totalSales; ?></div>
            </div>
        </div>

    </div>

    <!-- Inventory Chart -->

    <div class="section-heading">
        <h3>Inventory Analytics</h3>
        <span>Stock status overview</span>
    </div>

    <div class="chart-card">

        <div class="chart-heading">
            <div>
                <h4>Stock Health Report</h4>
                <p>Product availability across your inventory</p>
            </div>

            <span class="chart-label">LIVE DATA</span>
        </div>

        <div class="chart-container">
            <canvas id="stockChart"></canvas>
        </div>

        <div class="stock-summary">

            <div class="stock-item">
                <span class="stock-dot" style="background:#6558D3;"></span>
                In Stock: <?php echo $inStock; ?>
            </div>

            <div class="stock-item">
                <span class="stock-dot" style="background:#F3A65A;"></span>
                Low Stock: <?php echo $lowStock; ?>
            </div>

            <div class="stock-item">
                <span class="stock-dot" style="background:#E36B75;"></span>
                Out of Stock: <?php echo $outOfStock; ?>
            </div>

        </div>

    </div>

    <div class="section-heading">
        <h3>Management Modules</h3>
        <span>Shop management workspace</span>
    </div>

    <div class="row g-3">

        <div class="col-12 col-sm-6 col-lg-4">
            <div class="module-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="stat-icon purple-icon">▣</div>
                    <span class="module-number">01</span>
                </div>
                <h5>Product Management</h5>
                <p>Add, update and manage shop products.</p>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <div class="module-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="stat-icon orange-icon">▤</div>
                    <span class="module-number">02</span>
                </div>
                <h5>Category Management</h5>
                <p>Organize products into categories.</p>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <div class="module-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="stat-icon purple-icon">▥</div>
                    <span class="module-number">03</span>
                </div>
                <h5>Inventory Management</h5>
                <p>Monitor stock quantities and availability.</p>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <div class="module-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="stat-icon orange-icon">▧</div>
                    <span class="module-number">04</span>
                </div>
                <h5>POS & Sales</h5>
                <p>Process customer purchases and sales.</p>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <div class="module-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="stat-icon purple-icon">♙</div>
                    <span class="module-number">05</span>
                </div>
                <h5>Customer Management</h5>
                <p>Maintain customer information.</p>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <div class="module-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="stat-icon orange-icon">৳</div>
                    <span class="module-number">06</span>
                </div>
                <h5>Credit Ledger</h5>
                <p>Track customer dues and payments.</p>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-4">
            <div class="module-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="stat-icon purple-icon">▤</div>
                    <span class="module-number">07</span>
                </div>
                <h5>Reports</h5>
                <p>Generate sales and profit reports.</p>
            </div>
        </div>

    </div>

    <footer class="footer">
        © <?php echo date("Y"); ?> SSISMS. All rights reserved.
        <br>
        Small Shop Inventory & Sales Management System
    </footer>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const stockChartElement = document.getElementById("stockChart");

new Chart(stockChartElement, {
    type: "bar",

    data: {
        labels: ["In Stock", "Low Stock", "Out of Stock"],

        datasets: [{
            label: "Number of Products",

            data: [
                <?php echo $inStock; ?>,
                <?php echo $lowStock; ?>,
                <?php echo $outOfStock; ?>
            ],

            backgroundColor: [
                "#6558D3",
                "#F3A65A",
                "#E36B75"
            ],

            borderRadius: 7,
            borderSkipped: false,
            barThickness: 42
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            },

            tooltip: {
                backgroundColor: "#252B48",
                padding: 12,
                displayColors: true
            }
        },

        scales: {
            y: {
                beginAtZero: true,

                ticks: {
                    precision: 0,
                    color: "#8990A5"
                },

                grid: {
                    color: "#F0F0F5",
                    drawBorder: false
                }
            },

            x: {
                ticks: {
                    color: "#60677F",
                    font: {
                        size: 11,
                        weight: "600"
                    }
                },

                grid: {
                    display: false
                }
            }
        }
    }
});
</script>

</body>
</html>
