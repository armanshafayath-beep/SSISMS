
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";
require_once "../classes/Sale.php";

$database = new Database();
$conn = $database->connect();
$sale = new Sale($conn);

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if (isset($_GET["new"])) {
    unset($_SESSION["last_sale_id"]);
    header("Location: pos.php");
    exit;
}

$message = "";
$messageType = "danger";

$products = $sale->getProducts();
$customers = $sale->getCustomers();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page.");
    }

    $customerId = isset($_POST["customer_id"]) && $_POST["customer_id"] !== ""
        ? (int) $_POST["customer_id"]
        : null;

    $discount = (float) ($_POST["discount"] ?? 0);
    $tax = (float) ($_POST["tax"] ?? 0);

    $paymentMethod = $_POST["payment_method"] ?? "";
    $amountPaid = (float) ($_POST["amount_paid"] ?? 0);

    $productIds = $_POST["product_id"] ?? [];
    $quantities = $_POST["quantity"] ?? [];

    $items = [];

    if (is_array($productIds) && is_array($quantities)) {
        foreach ($productIds as $index => $productId) {
            $items[] = [
                "product_id" => (int) $productId,
                "quantity" => (int) ($quantities[$index] ?? 0)
            ];
        }
    }

    $result = $sale->createSale(
        $customerId,
        (int) $_SESSION["user_id"],
        $items,
        $discount,
        $tax,
        $paymentMethod,
        $amountPaid
    );

    if ($result["success"]) {

        $saleId = (int) $result["sale_id"];

        unset($_SESSION["last_sale_id"]);

        header("Location: ../invoices/invoice.php?id=" . $saleId);
        exit;

    } else {
        $message = $result["message"];
    }
}

$productsJson = json_encode(
    $products,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>POS & Sales | SSISMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #F4F5FA;
            color: #252B48;
            font-family: 'Inter', sans-serif;
        }

        .sidebar {
            width: 255px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #252B48;
            padding: 28px 18px;
            color: white;
            overflow-y: auto;
        }

        .brand {
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 35px;
            padding-left: 10px;
        }

        .brand span {
            color: #F3A65A;
        }

        .menu-label {
            font-size: 11px;
            color: #A7AAC0;
            font-weight: 700;
            letter-spacing: 1.3px;
            margin: 25px 10px 10px;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: #D7D9E7;
            padding: 12px 13px;
            margin: 4px 0;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 500;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #6558D3;
            color: white;
        }

        .logout {
            margin-top: 30px !important;
            color: #F3A65A !important;
        }

        .main {
            margin-left: 255px;
            padding: 35px;
        }

        .page-title {
            font-size: 27px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .subtitle {
            color: #85899F;
            font-size: 13px;
            margin-bottom: 28px;
        }

        .content-card {
            background: white;
            border: 1px solid #ECECF4;
            border-radius: 15px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(37,43,72,.04);
            margin-bottom: 22px;
        }

        .section-title {
            font-size: 17px;
            font-weight: 800;
            margin-bottom: 20px;
        }

        .form-label {
            font-size: 12px;
            font-weight: 700;
            color: #454A65;
        }

        .form-control,
        .form-select {
            border: 1px solid #E3E4ED;
            border-radius: 9px;
            padding: 11px 13px;
            font-size: 13px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #6558D3;
            box-shadow: 0 0 0 3px rgba(101,88,211,.10);
        }

        .btn-purple {
            background: #6558D3;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 11px 18px;
            font-size: 13px;
            font-weight: 700;
        }

        .btn-purple:hover {
            background: #5144BD;
            color: white;
        }

        .btn-orange {
            background: #F3A65A;
            color: #252B48;
            border: none;
            border-radius: 9px;
            padding: 11px 18px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
        }

        .btn-orange:hover {
            background: #E89543;
            color: #252B48;
        }

        .btn-remove {
            background: #FCE8E8;
            color: #C03939;
            border: none;
            border-radius: 7px;
            padding: 7px 11px;
            font-size: 12px;
            font-weight: 700;
        }

        .table {
            vertical-align: middle;
            font-size: 13px;
        }

        .table thead th {
            background: #F7F7FC;
            color: #85899F;
            font-size: 11px;
            text-transform: uppercase;
            padding: 14px 12px;
        }

        .table tbody td {
            padding: 14px 12px;
        }

        .bill-box {
            background: #F7F6FF;
            border-radius: 12px;
            padding: 20px;
        }

        .bill-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            font-size: 13px;
            border-bottom: 1px solid #E7E5F5;
        }

        .bill-total {
            font-size: 20px;
            font-weight: 800;
            color: #6558D3;
        }

        .payment-note {
            color: #85899F;
            font-size: 12px;
            margin-top: 7px;
        }

        .footer {
            text-align: center;
            color: #999CAF;
            font-size: 12px;
            margin-top: 30px;
        }

        @media(max-width:900px) {
            .sidebar {
                width: 210px;
            }

            .main {
                margin-left: 210px;
                padding: 25px;
            }
        }

        @media(max-width:650px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .page-title {
                font-size: 23px;
            }
        }
    </style>

</head>

<body>

<aside class="sidebar">

    <div class="brand">SSI<span>SMS</span></div>

    <div class="menu-label">MAIN MENU</div>
    <a href="../index.php">▦ Dashboard</a>

    <div class="menu-label">MANAGEMENT</div>
    <a href="products.php">▣ Products</a>
    <a href="categories.php">▤ Categories</a>
    <a href="inventory.php">▥ Inventory</a>
    <a href="pos.php" class="active">▧ POS & Sales</a>
    <a href="customers.php">♙ Customers</a>
    <a href="credit_ledger.php">৳ Credit Ledger</a>

    <div class="menu-label">BUSINESS</div>
    <a href="reports.php">▤ Reports</a>
    <a href="../profile.php">⚙ Profile</a>
    <a href="../logout.php" class="logout">↪ Logout</a>

</aside>

<main class="main">

    <h1 class="page-title">POS & Sales</h1>

    <p class="subtitle">
        Process customer purchases and generate sales invoices.
    </p>

    <?php if ($message !== ""): ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <?= htmlspecialchars($message) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>

    <form method="POST" action="pos.php" id="saleForm">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
        >

        <div class="content-card">

            <h2 class="section-title">Sale Information</h2>

            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">Select Customer</label>

                    <select name="customer_id" class="form-select">

                        <option value="">Walk-in Customer</option>

                        <?php foreach ($customers as $customer): ?>

                            <option value="<?= (int) $customer["id"] ?>">

                                <?= htmlspecialchars($customer["name"]) ?>

                                <?= !empty($customer["phone"])
                                    ? " - " . htmlspecialchars($customer["phone"])
                                    : "" ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-6">

                    <label class="form-label">Sale Date</label>

                    <input
                        type="text"
                        class="form-control"
                        value="<?= date("d M Y, h:i A") ?>"
                        readonly
                    >

                </div>

            </div>

        </div>

        <div class="content-card">

            <h2 class="section-title">Add Products</h2>

            <div class="row g-3 align-items-end">

                <div class="col-md-7">

                    <label class="form-label">Select Product</label>

                    <select id="productSelect" class="form-select">

                        <option value="">Choose a product</option>

                        <?php foreach ($products as $product): ?>

                            <option value="<?= (int) $product["id"] ?>">

                                <?= htmlspecialchars($product["product_name"]) ?>

                                — ৳<?= number_format($product["selling_price"], 2) ?>

                                (Stock: <?= (int) $product["quantity"] ?>)

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-3">

                    <label class="form-label">Quantity</label>

                    <input
                        type="number"
                        id="productQuantity"
                        class="form-control"
                        min="1"
                        value="1"
                    >

                </div>

                <div class="col-md-2">

                    <button
                        type="button"
                        class="btn-purple w-100"
                        onclick="addProduct()"
                    >
                        + Add
                    </button>

                </div>

            </div>

            <div class="table-responsive mt-4">

                <table class="table">

                    <thead>

                        <tr>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody id="cartBody">

                        <tr>

                            <td colspan="5" class="text-center text-secondary py-4">
                                No products added yet.
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </div>

        <div class="content-card">

            <h2 class="section-title">Bill Summary</h2>

            <div class="row g-4">

                <div class="col-md-6">

                    <label class="form-label">Discount (৳)</label>

                    <input
                        type="number"
                        name="discount"
                        id="discount"
                        class="form-control"
                        min="0"
                        step="0.01"
                        value="0"
                    >

                    <label class="form-label mt-3">Tax (৳)</label>

                    <input
                        type="number"
                        name="tax"
                        id="tax"
                        class="form-control"
                        min="0"
                        step="0.01"
                        value="0"
                    >

                </div>

                <div class="col-md-6">

                    <div class="bill-box">

                        <div class="bill-row">
                            <span>Subtotal</span>
                            <strong id="subtotalDisplay">৳0.00</strong>
                        </div>

                        <div class="bill-row">
                            <span>Discount</span>
                            <strong id="discountDisplay">৳0.00</strong>
                        </div>

                        <div class="bill-row">
                            <span>Tax</span>
                            <strong id="taxDisplay">৳0.00</strong>
                        </div>

                        <div class="bill-row border-0">
                            <span class="fw-bold">Final Amount</span>
                            <strong class="bill-total" id="finalDisplay">৳0.00</strong>
                        </div>

                    </div>

                </div>

            </div>

            <hr class="my-4">

            <h2 class="section-title">Payment Information</h2>

            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">Payment Method</label>

                    <select
                        name="payment_method"
                        id="paymentMethod"
                        class="form-select"
                        required
                    >

                        <option value="cash">Cash (Full Payment)</option>
                        <option value="credit">Credit (Pay Later)</option>
                        <option value="partial">Partial Payment</option>

                    </select>

                    <div class="payment-note">
                        Choose how much the customer is paying now.
                    </div>

                </div>

                <div class="col-md-6"
                     id="partialPaymentBox"
                     style="display:none;">

                    <label class="form-label">Amount Paid Now (৳)</label>

                    <input
                        type="number"
                        name="amount_paid"
                        id="amountPaid"
                        class="form-control"
                        min="0.01"
                        step="0.01"
                        placeholder="Enter paid amount"
                        disabled
                    >

                    <div class="payment-note">
                        The remaining amount will be recorded as due.
                    </div>

                </div>

                <div class="col-12">

                    <div class="bill-box">

                        <div class="bill-row">
                            <span>Payment Now</span>
                            <strong id="paymentNowDisplay">৳0.00</strong>
                        </div>

                        <div class="bill-row border-0">
                            <span>Remaining Due</span>
                            <strong id="dueDisplay">৳0.00</strong>
                        </div>

                    </div>

                </div>

            </div>

            <div class="d-flex justify-content-end mt-4">

                <button
                    type="submit"
                    class="btn-orange"
                    id="completeSaleButton"
                    disabled
                >
                    Complete Sale
                </button>

            </div>

        </div>

    </form>

    <div class="footer">
        © 2026 SSISMS. All rights reserved.<br>
        Small Shop Inventory & Sales Management System
    </div>

</main>

<script>

const products = <?= $productsJson ?: "[]" ?>;

let cart = [];

function money(value) {
    return "৳" + Number(value).toFixed(2);
}

function getSubtotal() {

    return cart.reduce(
        (sum, item) => sum + item.price * item.quantity,
        0
    );

}

function getFinalAmount() {

    const subtotal = getSubtotal();

    const discount = Math.max(
        0,
        Number(document.getElementById("discount").value) || 0
    );

    const tax = Math.max(
        0,
        Number(document.getElementById("tax").value) || 0
    );

    return subtotal - discount + tax;

}

function addProduct() {

    const productId = Number(
        document.getElementById("productSelect").value
    );

    const quantity = Number(
        document.getElementById("productQuantity").value
    );

    const product = products.find(
        item => Number(item.id) === productId
    );

    if (!product) {
        alert("Please select a product.");
        return;
    }

    if (!Number.isInteger(quantity) || quantity <= 0) {
        alert("Please enter a valid quantity.");
        return;
    }

    const existing = cart.find(
        item => item.productId === productId
    );

    const currentQuantity = existing
        ? existing.quantity
        : 0;

    if (currentQuantity + quantity > Number(product.quantity)) {

        alert(
            "Not enough stock. Available quantity: " +
            product.quantity
        );

        return;
    }

    if (existing) {

        existing.quantity += quantity;

    } else {

        cart.push({

            productId: Number(product.id),
            name: product.product_name,
            price: Number(product.selling_price),
            quantity: quantity,
            stock: Number(product.quantity)

        });

    }

    document.getElementById("productSelect").value = "";
    document.getElementById("productQuantity").value = 1;

    renderCart();

}

function removeProduct(productId) {

    cart = cart.filter(
        item => item.productId !== productId
    );

    renderCart();

}

function renderCart() {

    const tbody = document.getElementById("cartBody");

    tbody.innerHTML = "";

    if (cart.length === 0) {

        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center text-secondary py-4">
                    No products added yet.
                </td>
            </tr>
        `;

    }

    cart.forEach(item => {

        const row = document.createElement("tr");

        const values = [
            item.name,
            money(item.price),
            item.quantity,
            money(item.price * item.quantity)
        ];

        values.forEach(value => {

            const cell = document.createElement("td");

            cell.textContent = value;

            row.appendChild(cell);

        });

        const actionCell = document.createElement("td");

        const removeButton = document.createElement("button");

        removeButton.type = "button";
        removeButton.className = "btn-remove";
        removeButton.textContent = "Remove";

        removeButton.addEventListener(
            "click",
            () => removeProduct(item.productId)
        );

        actionCell.appendChild(removeButton);

        row.appendChild(actionCell);

        tbody.appendChild(row);

    });

    updateHiddenInputs();
    updateBill();

}

function updateHiddenInputs() {

    document.querySelectorAll(".cart-hidden").forEach(
        input => input.remove()
    );

    const form = document.getElementById("saleForm");

    cart.forEach(item => {

        const productInput = document.createElement("input");

        productInput.type = "hidden";
        productInput.name = "product_id[]";
        productInput.value = item.productId;
        productInput.className = "cart-hidden";

        const quantityInput = document.createElement("input");

        quantityInput.type = "hidden";
        quantityInput.name = "quantity[]";
        quantityInput.value = item.quantity;
        quantityInput.className = "cart-hidden";

        form.appendChild(productInput);
        form.appendChild(quantityInput);

    });

}

function updatePaymentFields() {

    const method = document.getElementById("paymentMethod").value;

    const box = document.getElementById("partialPaymentBox");

    const amountInput = document.getElementById("amountPaid");

    if (method === "partial") {

        box.style.display = "block";

        amountInput.disabled = false;
        amountInput.required = true;

    } else {

        box.style.display = "none";

        amountInput.disabled = true;
        amountInput.required = false;
        amountInput.value = "";

    }

    updateBill();

}

function updateBill() {

    const subtotal = getSubtotal();

    const discount = Math.max(
        0,
        Number(document.getElementById("discount").value) || 0
    );

    const tax = Math.max(
        0,
        Number(document.getElementById("tax").value) || 0
    );

    const finalAmount = subtotal - discount + tax;

    document.getElementById("subtotalDisplay").textContent =
        money(subtotal);

    document.getElementById("discountDisplay").textContent =
        money(discount);

    document.getElementById("taxDisplay").textContent =
        money(tax);

    document.getElementById("finalDisplay").textContent =
        money(finalAmount);

    const method = document.getElementById("paymentMethod").value;

    let paidNow = 0;

    if (method === "cash") {

        paidNow = finalAmount;

    } else if (method === "partial") {

        paidNow = Math.max(
            0,
            Number(document.getElementById("amountPaid").value) || 0
        );

    }

    const due = finalAmount - paidNow;

    document.getElementById("paymentNowDisplay").textContent =
        money(paidNow);

    document.getElementById("dueDisplay").textContent =
        money(due);

    const validBill =
        cart.length > 0 &&
        discount <= subtotal &&
        finalAmount > 0;

    let validPayment = true;

    if (method === "partial") {

        validPayment =
            paidNow > 0 &&
            paidNow < finalAmount;

    }

    document.getElementById("completeSaleButton").disabled =
        !(validBill && validPayment);

}

document.getElementById("discount").addEventListener(
    "input",
    updateBill
);

document.getElementById("tax").addEventListener(
    "input",
    updateBill
);

document.getElementById("paymentMethod").addEventListener(
    "change",
    updatePaymentFields
);

document.getElementById("amountPaid").addEventListener(
    "input",
    updateBill
);

document.getElementById("saleForm").addEventListener(
    "submit",
    function(event) {

        if (cart.length === 0) {

            event.preventDefault();

            alert("Please add at least one product.");

            return;

        }

        const method = document.getElementById("paymentMethod").value;

        const finalAmount = getFinalAmount();

        const paidNow = method === "cash"
            ? finalAmount
            : method === "credit"
                ? 0
                : Number(document.getElementById("amountPaid").value);

        if (
            method === "partial" &&
            (
                !Number.isFinite(paidNow) ||
                paidNow <= 0 ||
                paidNow >= finalAmount
            )
        ) {

            event.preventDefault();

            alert(
                "For partial payment, enter an amount greater than zero and less than the final amount."
            );

            return;

        }

        if (!confirm("Are you sure you want to complete this sale?")) {

            event.preventDefault();

            return;

        }

        const button = document.getElementById("completeSaleButton");

        button.disabled = true;
        button.textContent = "Processing...";

    }
);

updatePaymentFields();

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
