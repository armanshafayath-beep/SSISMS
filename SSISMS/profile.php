
<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$database = new Database();
$db = $database->connect();

$userId = (int) $_SESSION["user_id"];

if (empty($_SESSION["profile_csrf"])) {
    $_SESSION["profile_csrf"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Handle profile and password updates
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["profile_csrf"], $token)) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "danger";

    } else {

        $action = $_POST["action"] ?? "";

        try {

            if ($action === "update_profile") {

                $name = trim($_POST["name"] ?? "");
                $email = trim($_POST["email"] ?? "");

                if ($name === "" || $email === "") {

                    $message = "Name and email are required.";
                    $messageType = "danger";

                } elseif (strlen($name) > 100) {

                    $message = "Name cannot exceed 100 characters.";
                    $messageType = "danger";

                } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

                    $message = "Please enter a valid email address.";
                    $messageType = "danger";

                } else {

                    $check = $db->prepare(
                        "SELECT id FROM users WHERE email = ? AND id != ?"
                    );

                    $check->execute([$email, $userId]);

                    if ($check->fetch()) {

                        $message = "This email address is already in use.";
                        $messageType = "danger";

                    } else {

                        $update = $db->prepare(
                            "UPDATE users SET name = ?, email = ? WHERE id = ?"
                        );

                        $update->execute([$name, $email, $userId]);

                        $message = "Profile updated successfully!";
                        $messageType = "success";
                    }
                }

            } elseif ($action === "change_password") {

                $currentPassword = $_POST["current_password"] ?? "";
                $newPassword = $_POST["new_password"] ?? "";
                $confirmPassword = $_POST["confirm_password"] ?? "";

                $stmt = $db->prepare(
                    "SELECT password FROM users WHERE id = ?"
                );

                $stmt->execute([$userId]);
                $account = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$account || !password_verify($currentPassword, $account["password"])) {

                    $message = "Your current password is incorrect.";
                    $messageType = "danger";

                } elseif (strlen($newPassword) < 8) {

                    $message = "New password must be at least 8 characters.";
                    $messageType = "danger";

                } elseif ($newPassword !== $confirmPassword) {

                    $message = "New password and confirmation do not match.";
                    $messageType = "danger";

                } else {

                    $hashedPassword = password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );

                    $update = $db->prepare(
                        "UPDATE users SET password = ? WHERE id = ?"
                    );

                    $update->execute([$hashedPassword, $userId]);

                    $message = "Password changed successfully!";
                    $messageType = "success";
                }

            } else {

                $message = "Invalid action.";
                $messageType = "danger";
            }

        } catch (PDOException $e) {

            $message = "Something went wrong. Please try again.";
            $messageType = "danger";
        }
    }
}

// Get latest profile information
$stmt = $db->prepare(
    "SELECT id, name, email, role, created_at FROM users WHERE id = ?"
);

$stmt->execute([$userId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$name = $profile["name"];
$email = $profile["email"];
$role = $profile["role"];

$createdAt = !empty($profile["created_at"])
    ? date("d M Y", strtotime($profile["created_at"]))
    : "Not available";

$initial = strtoupper(substr($name, 0, 1));

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | SSISMS</title>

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
        }

        .nav-icon {
            width: 20px;
            text-align: center;
            font-size: 16px;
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

        .profile-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            margin-top: 28px;
        }

        .profile-banner {
            height: 145px;
            background: linear-gradient(115deg, #252B48, #6558D3);
            position: relative;
        }

        .profile-avatar {
            width: 105px;
            height: 105px;
            border-radius: 25px;
            background: var(--purple-light);
            border: 5px solid white;
            color: var(--purple);
            font-size: 38px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            position: absolute;
            left: 35px;
            bottom: -48px;
        }

        .profile-content {
            padding: 65px 35px 35px;
        }

        .profile-name {
            font-size: 23px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 7px;
        }

        .profile-role {
            display: inline-block;
            background: var(--purple-light);
            color: var(--purple);
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .section-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--navy);
            margin: 30px 0 17px;
        }

        .info-box {
            background: #FAFAFD;
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 18px;
            height: 100%;
        }

        .info-label {
            color: var(--muted);
            font-size: 11px;
            margin-bottom: 9px;
        }

        .info-value {
            color: var(--navy);
            font-size: 14px;
            font-weight: 700;
            word-break: break-word;
        }

        .form-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--navy);
        }

        .form-control {
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 13px;
        }

        .form-control:focus {
            border-color: var(--purple);
            box-shadow: 0 0 0 3px rgba(101, 88, 211, 0.12);
        }

        .btn-purple {
            background: var(--purple);
            color: white;
            border: none;
            border-radius: 9px;
            padding: 11px 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .btn-purple:hover {
            background: #5145B8;
            color: white;
        }

        .account-note {
            background: #FFF5E9;
            border: 1px solid #FCE2C6;
            border-radius: 11px;
            padding: 17px;
            margin-top: 22px;
            color: #8D612F;
            font-size: 12px;
            line-height: 1.7;
        }

        .footer {
            text-align: center;
            color: #A0A5B5;
            font-size: 10px;
            margin-top: 40px;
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

            .profile-content {
                padding: 65px 20px 25px;
            }
        }

    </style>

</head>

<body>

<aside class="sidebar">

    <div class="brand">SSI<span>SMS</span></div>

    <div class="sidebar-label">MAIN MENU</div>

    <a href="index.php" class="nav-link">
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

    <a href="profile.php" class="nav-link active">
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
        <h1 class="page-title">My Profile</h1>
        <p class="page-subtitle">
            Manage your personal account information and password.
        </p>
    </header>

    <section class="profile-card">

        <div class="profile-banner">
            <div class="profile-avatar"><?php echo e($initial); ?></div>
        </div>

        <div class="profile-content">

            <?php if ($message !== ""): ?>
                <div class="alert alert-<?php echo e($messageType); ?> alert-dismissible fade show" role="alert">
                    <?php echo e($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <h2 class="profile-name"><?php echo e($name); ?></h2>

            <span class="profile-role">
                <?php echo e($role); ?> Account
            </span>

            <h3 class="section-title">Account Information</h3>

            <div class="row g-3">

                <div class="col-12 col-md-6">
                    <div class="info-box">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo e($name); ?></div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="info-box">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?php echo e($email); ?></div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="info-box">
                        <div class="info-label">Account Role</div>
                        <div class="info-value"><?php echo e($role); ?></div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="info-box">
                        <div class="info-label">Account Created</div>
                        <div class="info-value"><?php echo e($createdAt); ?></div>
                    </div>
                </div>

            </div>

            <h3 class="section-title">Edit Profile</h3>

            <form method="POST" action="profile.php">

                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["profile_csrf"]); ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label class="form-label">Full Name</label>
                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            maxlength="100"
                            value="<?php echo e($name); ?>"
                            required
                        >
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Email Address</label>
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            maxlength="150"
                            value="<?php echo e($email); ?>"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-purple">
                            Save Profile Changes
                        </button>
                    </div>

                </div>

            </form>

            <h3 class="section-title">Change Password</h3>

            <form method="POST" action="profile.php">

                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["profile_csrf"]); ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="row g-3">

                    <div class="col-12">
                        <label class="form-label">Current Password</label>
                        <input
                            type="password"
                            name="current_password"
                            class="form-control"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">New Password</label>
                        <input
                            type="password"
                            name="new_password"
                            class="form-control"
                            minlength="8"
                            required
                            autocomplete="new-password"
                        >
                        <small class="text-muted">Minimum 8 characters.</small>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Confirm New Password</label>
                        <input
                            type="password"
                            name="confirm_password"
                            class="form-control"
                            minlength="8"
                            required
                            autocomplete="new-password"
                        >
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-purple">
                            Update Password
                        </button>
                    </div>

                </div>

            </form>

            <div class="account-note">
                <strong>Account Security</strong><br>
                Your password is securely stored using password hashing.
                Always use a strong password and never share your login details.
            </div>

        </div>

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
