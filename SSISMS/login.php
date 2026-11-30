<?php
session_start();

require_once "config/database.php";
require_once "classes/User.php";

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$database = new Database();
$db = $database->connect();
$user = new User($db);

$error = "";
$email = "";

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = "Invalid request. Please try again.";

    } elseif ($email === "" || $password === "") {
        $error = "Please enter your email and password.";

    } else {
        $loggedInUser = $user->login($email, $password);

        if ($loggedInUser) {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $loggedInUser["id"];
            $_SESSION["user_name"] = $loggedInUser["name"];
            $_SESSION["user_email"] = $loggedInUser["email"];
            $_SESSION["user_role"] = $loggedInUser["role"];

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

            header("Location: index.php");
            exit;

        } else {
            $error = "Incorrect email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SSISMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            min-height: 100vh;
            background: #f3f6fa;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1050px;
            background: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            box-shadow: 0 20px 60px rgba(15, 35, 65, 0.10);
        }

        .brand-panel {
            background: linear-gradient(145deg, #10243e, #173b55);
            color: #ffffff;
            padding: 55px 42px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand-logo {
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .brand-logo span {
            color: #43d6bd;
        }

        .brand-content h1 {
            font-size: 35px;
            line-height: 1.25;
            font-weight: 800;
            margin-bottom: 18px;
        }

        .brand-content p {
            color: #c4d3df;
            line-height: 1.8;
            font-size: 14px;
        }

        .brand-footer {
            color: #a9bdcc;
            font-size: 11px;
            letter-spacing: 2px;
            font-weight: 600;
        }

        .form-panel {
            padding: 65px 55px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-heading h2 {
            color: #14283e;
            font-size: 29px;
            font-weight: 800;
        }

        .form-heading p {
            color: #7b8795;
            font-size: 14px;
        }

        .form-label {
            color: #34475b;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            height: 50px;
            border: 1px solid #dce3eb;
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #20b99f;
            box-shadow: 0 0 0 3px rgba(32, 185, 159, 0.12);
        }

        .btn-login {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 9px;
            background: #159f8b;
            color: white;
            font-weight: 700;
            transition: 0.2s;
        }

        .btn-login:hover {
            background: #107e70;
            color: white;
            transform: translateY(-1px);
        }

        .signup-link {
            color: #159f8b;
            font-weight: 700;
            text-decoration: none;
        }

        .signup-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .login-wrapper {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding: 30px;
                min-height: 230px;
            }

            .brand-content h1 {
                font-size: 27px;
                margin-top: 35px;
            }

            .brand-footer {
                margin-top: 25px;
            }

            .form-panel {
                padding: 40px 25px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <section class="brand-panel">

        <div class="brand-logo">
            SSI<span>SMS</span>
        </div>

        <div class="brand-content">
            <h1>Welcome back.<br>Run your shop smarter.</h1>

            <p>
                Access your shop management workspace
                and keep your daily business operations organized.
            </p>
        </div>

        <div class="brand-footer">
            SMALL SHOP INVENTORY & SALES MANAGEMENT
        </div>

    </section>

    <section class="form-panel">

        <div class="form-heading mb-4">
            <h2>Sign In</h2>
            <p>Enter your account details to continue.</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                       placeholder="name@example.com"
                       value="<?php echo htmlspecialchars($email); ?>"
                       required>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Enter your password"
                       required>
            </div>

            <button type="submit" class="btn btn-login">
                Sign In
            </button>

        </form>

        <p class="text-center mt-4 mb-0" style="font-size:14px;color:#7b8795;">
            Don't have an account?
            <a href="signup.php" class="signup-link">Create Account</a>
        </p>

    </section>

</div>

</body>
</html>
