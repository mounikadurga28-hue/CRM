
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$message = "";

// ADD SALE
if (isset($_POST['add_sale'])) {

    $customer_id = (int)$_POST['customer_id'];
    $product_id = (int)$_POST['product_id'];

    $employee_id = !empty($_POST['employee_id'])
        ? (int)$_POST['employee_id']
        : null;

    $quantity = (int)$_POST['quantity'];
    $sale_date = $_POST['sale_date'];
    $payment_status = $_POST['payment_status'];

    if (
        $customer_id > 0 &&
        $product_id > 0 &&
        $quantity > 0 &&
        in_array($payment_status, ['pending', 'paid', 'cancelled'], true)
    ) {

        // GET PRODUCT PRICE
        $product_stmt = mysqli_prepare(
            $conn,
            "SELECT price FROM products WHERE id = ?"
        );

        mysqli_stmt_bind_param($product_stmt, "i", $product_id);
        mysqli_stmt_execute($product_stmt);

        $product_result = mysqli_stmt_get_result($product_stmt);
        $product = mysqli_fetch_assoc($product_result);

        // CHECK CUSTOMER
        $customer_stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM customers WHERE id = ?"
        );

        mysqli_stmt_bind_param($customer_stmt, "i", $customer_id);
        mysqli_stmt_execute($customer_stmt);

        $customer_result = mysqli_stmt_get_result($customer_stmt);

        if ($product && mysqli_num_rows($customer_result) > 0) {

            $price = (float)$product['price'];
            $total_amount = $price * $quantity;

            // INSERT SALE
            $sql = "INSERT INTO sales
                    (customer_id, product_id, employee_id, quantity,
                     total_amount, sale_date, payment_status)
                    VALUES (?, ?, ?, ?, ?, NULLIF(?, ''), ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "iiiidss",
                $customer_id,
                $product_id,
                $employee_id,
                $quantity,
                $total_amount,
                $sale_date,
                $payment_status
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Sale added successfully!";
            } else {
                $message = "Error adding sale: " . mysqli_error($conn);
            }

        } else {
            $message = "Please select a valid customer and product.";
        }

    } else {
        $message = "Please fill all required fields correctly.";
    }
}


// DELETE SALE
if (isset($_POST['delete_sale'])) {

    $sale_id = (int)$_POST['sale_id'];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM sales WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $sale_id);

    if (mysqli_stmt_execute($stmt)) {
        $message = "Sale deleted successfully!";
    } else {
        $message = "Unable to delete sale.";
    }
}


// SUMMARY CARDS
$total_sales = 0;
$paid_revenue = 0;
$products_sold = 0;

$result = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_sales,
        COALESCE(SUM(CASE WHEN payment_status = 'paid'
            THEN total_amount ELSE 0 END), 0) AS paid_revenue,
        COALESCE(SUM(quantity), 0) AS products_sold
     FROM sales"
);

if ($result) {
    $summary = mysqli_fetch_assoc($result);

    $total_sales = $summary['total_sales'];
    $paid_revenue = $summary['paid_revenue'];
    $products_sold = $summary['products_sold'];
}


// GET CUSTOMERS
$customers = mysqli_query(
    $conn,
    "SELECT id, name FROM customers ORDER BY name ASC"
);


// GET PRODUCTS
$products = mysqli_query(
    $conn,
    "SELECT id, product_name, price
     FROM products
     ORDER BY product_name ASC"
);


// GET EMPLOYEES
$employees = mysqli_query(
    $conn,
    "SELECT e.id, u.name
     FROM employees e
     INNER JOIN users u ON e.user_id = u.id
     WHERE e.status = 'active'
     ORDER BY u.name ASC"
);


// GET SALES
$sales = mysqli_query(
    $conn,
    "SELECT
        s.*,
        c.name AS customer_name,
        p.product_name,
        p.price,
        u.name AS employee_name
     FROM sales s
     LEFT JOIN customers c ON s.customer_id = c.id
     LEFT JOIN products p ON s.product_id = p.id
     LEFT JOIN employees e ON s.employee_id = e.id
     LEFT JOIN users u ON e.user_id = u.id
     ORDER BY s.id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales Management</title>

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet" href="../assets/css/sales.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <div class="page-header">
        <h2>Sales Management</h2>
        <p>Manage customer sales and payment details.</p>
    </div>


    <?php if ($message != ""): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <!-- SUMMARY CARDS -->

    <div class="summary-cards">

        <div class="summary-card">

            <div class="summary-icon blue">
                <i class="fa-solid fa-cart-shopping"></i>
            </div>

            <div>
                <h3><?php echo $total_sales; ?></h3>
                <p>Total Sales</p>
            </div>

        </div>


        <div class="summary-card">

            <div class="summary-icon green">
                <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>

            <div>
                <h3>₹<?php echo number_format($paid_revenue, 2); ?></h3>
                <p>Paid Revenue</p>
            </div>

        </div>


        <div class="summary-card">

            <div class="summary-icon orange">
                <i class="fa-solid fa-box"></i>
            </div>

            <div>
                <h3><?php echo $products_sold; ?></h3>
                <p>Products Sold</p>
            </div>

        </div>

    </div>


    <!-- FORM AND TABLE -->

    <div class="content-grid">


        <!-- ADD SALE FORM -->

        <div class="panel">

            <h3>
                <i class="fa-solid fa-plus"></i>
                Add New Sale
            </h3>

            <form method="POST">

                <div class="form-group">

                    <label>Customer *</label>

                    <select name="customer_id" required>

                        <option value="">Select Customer</option>

                        <?php if ($customers): ?>

                            <?php while ($customer = mysqli_fetch_assoc($customers)): ?>

                                <option value="<?php echo $customer['id']; ?>">
                                    <?php echo htmlspecialchars($customer['name']); ?>
                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label>Product *</label>

                    <select name="product_id" id="product_id" required>

                        <option value="">Select Product</option>

                        <?php if ($products): ?>

                            <?php while ($product = mysqli_fetch_assoc($products)): ?>

                                <option
                                    value="<?php echo $product['id']; ?>"
                                    data-price="<?php echo $product['price']; ?>"
                                >
                                    <?php echo htmlspecialchars($product['product_name']); ?>
                                    - ₹<?php echo number_format($product['price'], 2); ?>
                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label>Employee</label>

                    <select name="employee_id">

                        <option value="">Unassigned</option>

                        <?php if ($employees): ?>

                            <?php while ($employee = mysqli_fetch_assoc($employees)): ?>

                                <option value="<?php echo $employee['id']; ?>">
                                    <?php echo htmlspecialchars($employee['name']); ?>
                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label>Quantity *</label>

                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        min="1"
                        value="1"
                        required
                    >

                </div>


                <div class="total-preview">

                    <span>Estimated Total</span>

                    <strong id="total_amount">₹0.00</strong>

                </div>


                <div class="form-group">

                    <label>Sale Date *</label>

                    <input
                        type="date"
                        name="sale_date"
                        value="<?php echo date('Y-m-d'); ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>Payment Status *</label>

                    <select name="payment_status" required>

                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="cancelled">Cancelled</option>

                    </select>

                </div>


                <button type="submit" name="add_sale" class="submit-btn">

                    <i class="fa-solid fa-plus"></i>
                    Add Sale

                </button>

            </form>

        </div>



        <!-- RECENT SALES TABLE -->

        <div class="panel">

            <h3>
                <i class="fa-solid fa-clock-rotate-left"></i>
                Recent Sales
            </h3>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Employee</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php if ($sales && mysqli_num_rows($sales) > 0): ?>

                        <?php $serial_number = 1; ?>

                        <?php while ($sale = mysqli_fetch_assoc($sales)): ?>

                            <tr>

                                <td>
                                    <?php echo $serial_number++; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($sale['customer_name'] ?? 'N/A'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($sale['product_name'] ?? 'N/A'); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($sale['employee_name'] ?? 'Unassigned'); ?>
                                </td>

                                <td>
                                    <?php echo $sale['quantity']; ?>
                                </td>

                                <td>
                                    ₹<?php echo number_format($sale['total_amount'], 2); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($sale['sale_date'] ?? 'N/A'); ?>
                                </td>

                                <td>

                                    <span class="status <?php echo htmlspecialchars($sale['payment_status']); ?>">

                                        <?php echo htmlspecialchars($sale['payment_status']); ?>

                                    </span>

                                </td>

                                <td>

                                    <form
                                        method="POST"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this sale?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="sale_id"
                                            value="<?php echo $sale['id']; ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="delete_sale"
                                            class="delete-btn"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="9" class="empty-message">
                                No sales found.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- PRODUCT PRICE AND TOTAL CALCULATION -->

<script>

const productSelect = document.getElementById("product_id");
const quantityInput = document.getElementById("quantity");
const totalAmount = document.getElementById("total_amount");

function calculateTotal() {

    const selectedOption =
        productSelect.options[productSelect.selectedIndex];

    const price = parseFloat(
        selectedOption.getAttribute("data-price")
    ) || 0;

    const quantity = parseInt(quantityInput.value) || 0;

    const total = price * quantity;

    totalAmount.textContent =
        "₹" + total.toLocaleString("en-IN", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

}

productSelect.addEventListener("change", calculateTotal);
quantityInput.addEventListener("input", calculateTotal);

</script>

</body>
</html>
