
<?php
$currentPage = basename($_SERVER["PHP_SELF"]);
?>

<aside class="ssisms-sidebar">

    <div class="sidebar-section-title">MAIN MENU</div>

    <a href="/SSISMS/index.php"
       class="sidebar-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">
        <span>▦</span> Dashboard
    </a>

    <div class="sidebar-section-title">MANAGEMENT</div>

    <a href="/SSISMS/admin/products.php"
       class="sidebar-link <?php echo $currentPage === 'products.php' ? 'active' : ''; ?>">
        <span>▣</span> Products
    </a>

    <a href="/SSISMS/admin/categories.php"
       class="sidebar-link <?php echo $currentPage === 'categories.php' ? 'active' : ''; ?>">
        <span>▤</span> Categories
    </a>

    <a href="/SSISMS/admin/inventory.php"
       class="sidebar-link <?php echo $currentPage === 'inventory.php' ? 'active' : ''; ?>">
        <span>▥</span> Inventory
    </a>

    <a href="/SSISMS/admin/pos.php"
       class="sidebar-link <?php echo $currentPage === 'pos.php' ? 'active' : ''; ?>">
        <span>▧</span> POS & Sales
    </a>

    <a href="/SSISMS/admin/customers.php"
       class="sidebar-link <?php echo $currentPage === 'customers.php' ? 'active' : ''; ?>">
        <span>♙</span> Customers
    </a>

    <a href="/SSISMS/admin/credit_ledger.php"
       class="sidebar-link <?php echo $currentPage === 'credit_ledger.php' ? 'active' : ''; ?>">
        <span>৳</span> Credit Ledger
    </a>

    <div class="sidebar-section-title">BUSINESS</div>

    <a href="/SSISMS/admin/reports.php"
       class="sidebar-link <?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">
        <span>▤</span> Reports
    </a>

    <a href="/SSISMS/profile.php"
       class="sidebar-link <?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">
        <span>⚙</span> Profile
    </a>

    <a href="/SSISMS/logout.php" class="sidebar-link logout-link">
        <span>↪</span> Logout
    </a>

</aside>

<style>
.ssisms-sidebar {
    width: 250px;
    min-height: 100vh;
    padding: 24px 15px;
    background: #252B48;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

.sidebar-section-title {
    margin: 20px 12px 10px;
    color: #9298b5;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.2px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    margin-bottom: 5px;
    border-radius: 9px;
    color: #d6d8e5;
    font-size: 13px;
    text-decoration: none;
    transition: 0.2s ease;
}

.sidebar-link span {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

.sidebar-link:hover {
    background: #343b60;
    color: #ffffff;
}

.sidebar-link.active {
    background: #6558D3;
    color: #ffffff;
    font-weight: 600;
}

.sidebar-link.logout-link {
    margin-top: 20px;
    color: #F3A65A;
}

.sidebar-link.logout-link:hover {
    background: #343b60;
}

@media (max-width: 768px) {
    .ssisms-sidebar {
        width: 100%;
        min-height: auto;
    }
}
</style>
