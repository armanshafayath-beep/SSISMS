
<?php

require_once "../includes/auth_check.php";
require_once "../config/database.php";
require_once "../classes/Sale.php";

$database = new Database();
$db = $database->connect();

$sale = new Sale($db);

$saleId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$saleId || $saleId <= 0) {
    die("Invalid invoice ID.");
}

$invoice = $sale->getSaleById($saleId);

if (!$invoice) {
    http_response_code(404);
    die("Invoice not found.");
}

$items = $sale->getSaleItems($saleId);

function escapeInvoice($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$amountPaid = (float) $invoice["amount_paid"];
$amountDue = (float) $invoice["amount_due"];
$finalAmount = (float) $invoice["final_amount"];

if ($amountDue <= 0) {
    $paymentStatus = "PAID";
} elseif ($amountPaid > 0) {
    $paymentStatus = "PARTIALLY PAID";
} else {
    $paymentStatus = "UNPAID";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Invoice #<?php echo $saleId; ?> | SSISMS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            background: #F4F5FA;
            font-family: Arial, Helvetica, sans-serif;
            color: #252B48;
        }

        .invoice-container {
            max-width: 850px;
            margin: auto;
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(37, 43, 72, 0.08);
        }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 25px;
            border-bottom: 2px solid #6558D3;
        }

        .brand h1 {
            margin: 0;
            color: #6558D3;
            font-size: 28px;
        }

        .brand p {
            color: #9295A7;
            font-size: 12px;
            margin-top: 6px;
        }

        .invoice-title {
            text-align: right;
        }

        .invoice-title h2 {
            margin: 0;
            font-size: 25px;
            color: #252B48;
        }

        .invoice-title p {
            margin: 7px 0 0;
            color: #9295A7;
            font-size: 13px;
        }

        .invoice-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 28px 0;
        }

        .detail-box {
            padding: 17px;
            background: #F4F5FA;
            border-radius: 9px;
        }

        .detail-box h3 {
            margin: 0 0 12px;
            color: #6558D3;
            font-size: 13px;
        }

        .detail-box p {
            margin: 7px 0;
            font-size: 13px;
            color: #555b70;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th {
            background: #252B48;
            color: #ffffff;
            padding: 13px 10px;
            text-align: left;
            font-size: 12px;
        }

        td {
            padding: 13px 10px;
            border-bottom: 1px solid #E8E9F1;
            font-size: 13px;
        }

        .text-right {
            text-align: right;
        }

        .summary {
            width: 310px;
            max-width: 100%;
            margin: 25px 0 0 auto;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 9px 0;
            font-size: 13px;
            border-bottom: 1px solid #E8E9F1;
        }

        .summary-row.final {
            color: #6558D3;
            font-size: 17px;
            font-weight: bold;
            border-bottom: 2px solid #6558D3;
        }

        .payment-status {
            display: inline-block;
            margin-top: 22px;
            padding: 9px 16px;
            border-radius: 20px;
            background: #F4F5FA;
            color: #6558D3;
            font-size: 12px;
            font-weight: bold;
        }

        .invoice-footer {
            margin-top: 45px;
            padding-top: 20px;
            border-top: 1px solid #E8E9F1;
            text-align: center;
            color: #9295A7;
            font-size: 12px;
        }

        .actions {
            max-width: 850px;
            margin: 20px auto;
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .action-btn {
            display: inline-block;
            padding: 11px 20px;
            border: none;
            border-radius: 8px;
            background: #6558D3;
            color: #ffffff;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
        }

        .back-btn {
            background: #252B48;
        }

        @media print {
            body {
                padding: 0;
                background: #ffffff;
            }

            .invoice-container {
                max-width: 100%;
                padding: 15px;
                box-shadow: none;
            }

            .actions {
                display: none;
            }
        }

        @media (max-width: 600px) {
            .invoice-container {
                padding: 20px 14px;
            }

            .invoice-header {
                flex-direction: column;
            }

            .invoice-title {
                text-align: left;
            }

            .invoice-details {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 11px;
            }

            th, td {
                padding: 9px 5px;
            }
        }
    </style>
</head>

<body>

<div class="invoice-container">

    <div class="invoice-header">

        <div class="brand">
            <h1>SSISMS</h1>
            <p>Small Shop Inventory & Sales Management System</p>
        </div>

        <div class="invoice-title">
            <h2>INVOICE</h2>
            <p>Invoice No: #<?php echo $saleId; ?></p>
            <p>
                Date:
                <?php echo escapeInvoice($invoice["sale_date"]); ?>
            </p>
        </div>

    </div>

    <div class="invoice-details">

        <div class="detail-box">
            <h3>CUSTOMER INFORMATION</h3>

            <p>
                <strong>Name:</strong>
                <?php echo escapeInvoice($invoice["customer_name"] ?? "Walk-in Customer"); ?>
            </p>
        </div>

        <div class="detail-box">
            <h3>SALE INFORMATION</h3>

            <p>
                <strong>Sale ID:</strong>
                #<?php echo $saleId; ?>
            </p>

            <p>
                <strong>Staff:</strong>
                <?php echo escapeInvoice($invoice["staff_name"]); ?>
            </p>
        </div>

    </div>

    <table>

        <thead>
            <tr>
                <th>Product</th>
                <th class="text-right">Price</th>
                <th class="text-right">Quantity</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($items as $item): ?>

                <tr>
                    <td>
                        <?php echo escapeInvoice($item["product_name"]); ?>
                    </td>

                    <td class="text-right">
                        ৳<?php echo number_format((float) $item["unit_price"], 2); ?>
                    </td>

                    <td class="text-right">
                        <?php echo (int) $item["quantity"]; ?>
                    </td>

                    <td class="text-right">
                        ৳<?php echo number_format((float) $item["subtotal"], 2); ?>
                    </td>
                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <div class="summary">

        <div class="summary-row">
            <span>Subtotal</span>
            <strong>
                ৳<?php echo number_format((float) $invoice["total_amount"], 2); ?>
            </strong>
        </div>

        <div class="summary-row">
            <span>Discount</span>
            <strong>
                ৳<?php echo number_format((float) $invoice["discount"], 2); ?>
            </strong>
        </div>

        <div class="summary-row">
            <span>Tax</span>
            <strong>
                ৳<?php echo number_format((float) $invoice["tax"], 2); ?>
            </strong>
        </div>

        <div class="summary-row final">
            <span>Final Amount</span>
            <strong>
                ৳<?php echo number_format($finalAmount, 2); ?>
            </strong>
        </div>

        <div class="summary-row">
            <span>Amount Paid</span>
            <strong>
                ৳<?php echo number_format($amountPaid, 2); ?>
            </strong>
        </div>

        <div class="summary-row">
            <span>Amount Due</span>
            <strong>
                ৳<?php echo number_format($amountDue, 2); ?>
            </strong>
        </div>

    </div>

    <div class="payment-status">
        <?php echo escapeInvoice($paymentStatus); ?>
    </div>

    <div class="invoice-footer">
        <p>Thank you for your purchase!</p>
        <strong>SSISMS</strong>
        <p>CONNECT • MANAGE • GROW</p>
    </div>

</div>

<div class="actions">

    <button class="action-btn" onclick="window.print()">
        Print Invoice
    </button>

    <a href="../admin/pos.php" class="action-btn back-btn">
        Back to POS
    </a>

</div>

</body>
</html>
