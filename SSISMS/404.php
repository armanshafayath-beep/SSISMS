
<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | SSISMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #252B48;
            --purple: #6558D3;
            --orange: #F3A65A;
            --background: #F4F5FA;
            --white: #FFFFFF;
        }

        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            background: var(--background);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .error-card {
            width: 100%;
            max-width: 650px;
            background: var(--white);
            border: 1px solid #E9EAF2;
            border-radius: 22px;
            padding: 55px 35px;
            text-align: center;
            box-shadow: 0 15px 45px rgba(37, 43, 72, 0.08);
        }

        .brand {
            display: inline-block;
            background: var(--navy);
            color: var(--white);
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
            padding: 10px 22px;
            border-radius: 10px;
            margin-bottom: 38px;
        }

        .brand span {
            color: var(--orange);
        }

        .error-code {
            font-size: clamp(85px, 18vw, 145px);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -8px;
            color: var(--purple);
            margin-bottom: 20px;
        }

        .error-title {
            color: var(--navy);
            font-size: 25px;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .error-text {
            color: #8990A5;
            font-size: 14px;
            line-height: 1.8;
            max-width: 430px;
            margin: 0 auto 28px;
        }

        .home-btn {
            display: inline-block;
            background: var(--purple);
            color: var(--white);
            padding: 13px 25px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: 0.2s;
        }

        .home-btn:hover {
            background: var(--navy);
            color: var(--white);
            transform: translateY(-2px);
        }

        .footer {
            color: #A0A5B5;
            font-size: 10px;
            margin-top: 38px;
            line-height: 1.8;
        }

        @media (max-width: 480px) {
            .error-card {
                padding: 40px 20px;
            }

            .error-title {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

    <main class="error-card">

        <div class="brand">SSI<span>SMS</span></div>

        <div class="error-code">404</div>

        <h1 class="error-title">Page Not Found</h1>

        <p class="error-text">
            Sorry! The page you are looking for does not exist,
            may have been moved, or is temporarily unavailable.
        </p>

        <a href="index.php" class="home-btn">
            ← Back to Dashboard
        </a>

        <div class="footer">
            © <?php echo date("Y"); ?> SSISMS. All rights reserved.
            <br>
            Small Shop Inventory & Sales Management System
        </div>

    </main>

</body>
</html>
