
<?php
session_start();

require_once "config/database.php";
require_once "classes/User.php";

$database = new Database();
$db = $database->connect();
$user = new User($db);

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "danger";

$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $message = "Invalid request. Please try again.";

    } elseif ($name === "" || $email === "" || $password === "") {
        $message = "Please fill in all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirmPassword) {
        $message = "Passwords do not match.";

    } else {
        try {
            if ($user->findByEmail($email)) {
                $message = "This email address is already registered.";
            } else {
                if ($user->register($name, $email, $password)) {
                    $message = "Account created successfully! You can now log in.";
                    $messageType = "success";

                    $name = "";
                    $email = "";
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                } else {
                    $message = "Unable to create your account. Please try again.";
                }
            }
        } catch (PDOException $e) {
            $message = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | SSISMS</title>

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

        .signup-wrapper {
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
            padding: 50px 55px;
        }

        .form-heading h2 {
            color: #14283e;
            font-size: 28px;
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
            height: 49px;
            border: 1px solid #dce3eb;
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #20b99f;
            box-shadow: 0 0 0 3px rgba(32, 185, 159, 0.12);
        }

        .btn-signup {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 9px;
            background: #159f8b;
            color: white;
            font-weight: 700;
            transition: 0.2s;
        }

        .btn-signup:hover {
            background: #107e70;
            color: white;
            transform: translateY(-1px);
        }

        .login-link {
            color: #159f8b;
            font-weight: 700;
            text-decoration: none;
        }

        .login-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .signup-wrapper {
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
                padding: 35px 25px;
            }
        }
    </style>
</head>

<body>

<div class="signup-wrapper">

    <section class="brand-panel">

        <div class="brand-logo">
            SSI<span>SMS</span>
        </div>

        <div class="brand-content">
            <h1>Manage your shop.<br>Grow your business.</h1>

            <p>
                A smarter way to manage products, inventory,
                sales and customer records — all in one place.
            </p>
        </div>

        <div class="brand-footer">
            SMALL SHOP INVENTORY & SALES MANAGEMENT
        </div>

    </section>

    <section class="form-panel">

        <div class="form-heading mb-4">
            <h2>Create Account</h2>
            <p>Register a staff account to get started.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="signup.php">

            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control"
                       placeholder="Enter your full name"
                       value="<?php echo htmlspecialchars($name); ?>"
                       maxlength="100" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                       placeholder="name@example.com"
                       value="<?php echo htmlspecialchars($email); ?>"
                       maxlength="150" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Minimum 8 characters"
                       minlength="8" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password"
                       class="form-control"
                       placeholder="Enter password again"
                       minlength="8" required>
            </div>

            <button type="submit" class="btn btn-signup">
                Create Account
            </button>

        </form>

        <p class="text-center mt-4 mb-0" style="font-size:14px;color:#7b8795;">
            Already have an account?
            <a href="login.php" class="login-link">Sign In</a>
        </p>

    </section>

</div>

</body>
</html>

