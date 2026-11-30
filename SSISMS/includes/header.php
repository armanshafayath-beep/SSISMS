

<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? "SSISMS";
$userName = $_SESSION["user_name"] ?? "User";
$userRole = $_SESSION["user_role"] ?? "Staff";

?>

<header class="ssisms-header">

    <div class="header-left">
        <div class="header-logo">S</div>

        <div class="header-brand">
            <h2>SSISMS</h2>
            <span>Small Shop Management</span>
        </div>
    </div>

    <div class="header-right">

        <div class="header-user">
            <div class="user-avatar">
                <?php echo strtoupper(substr($userName, 0, 1)); ?>
            </div>

            <div class="user-details">
                <strong>
                    <?php echo htmlspecialchars($userName); ?>
                </strong>

                <span>
                    <?php echo htmlspecialchars(ucfirst($userRole)); ?> Account
                </span>
            </div>
        </div>

    </div>

</header>

<style>
.ssisms-header {
    width: 100%;
    min-height: 76px;
    padding: 12px 28px;
    background: #ffffff;
    border-bottom: 1px solid #e8e9f1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

.header-left,
.header-right,
.header-user {
    display: flex;
    align-items: center;
}

.header-left {
    gap: 12px;
}

.header-logo {
    width: 45px;
    height: 45px;
    border-radius: 13px;
    background: #6558D3;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    font-weight: bold;
}

.header-brand h2 {
    margin: 0;
    color: #252B48;
    font-size: 20px;
    font-weight: 700;
}

.header-brand span {
    display: block;
    margin-top: 3px;
    color: #85899d;
    font-size: 11px;
}

.header-user {
    gap: 10px;
}

.user-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #f0edff;
    color: #6558D3;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    font-weight: bold;
}

.user-details strong {
    display: block;
    color: #252B48;
    font-size: 13px;
}

.user-details span {
    display: block;
    margin-top: 4px;
    color: #9295a7;
    font-size: 11px;
}

@media (max-width: 576px) {
    .ssisms-header {
        padding: 12px 15px;
    }

    .header-brand h2 {
        font-size: 17px;
    }
}
</style>
