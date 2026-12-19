
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$message = "";

// ADD CUSTOMER
if (isset($_POST['add_customer'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $company = trim($_POST['company']);
    $address = trim($_POST['address']);

    if ($name === "") {
        $message = "Customer name is required!";
    } else {

        $stmt = mysqli_prepare($conn,
            "INSERT INTO customers (name, email, phone, company, address)
             VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt, "sssss",
            $name, $email, $phone, $company, $address
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: customers.php?success=added");
            exit();
        } else {
            $message = "Unable to add customer.";
        }
    }
}

// DELETE CUSTOMER
if (isset($_POST['delete_customer'])) {

    $id = (int)$_POST['customer_id'];

    $stmt = mysqli_prepare($conn,
        "DELETE FROM customers WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: customers.php?success=deleted");
        exit();
    } else {
        $message = "Unable to delete customer.";
    }
}

// TOTAL CUSTOMERS
$countResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM customers"
);

$totalCustomers = mysqli_fetch_assoc($countResult)['total'];

// NEW CUSTOMERS - LAST 30 DAYS
$newResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM customers
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
);

$newCustomers = mysqli_fetch_assoc($newResult)['total'];

// SEARCH CUSTOMERS
$search = trim($_GET['search'] ?? '');

if ($search !== "") {

    $value = "%" . $search . "%";

    $stmt = mysqli_prepare($conn,
        "SELECT * FROM customers
         WHERE name LIKE ?
         OR email LIKE ?
         OR phone LIKE ?
         OR company LIKE ?
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param(
        $stmt, "ssss",
        $value, $value, $value, $value
    );

    mysqli_stmt_execute($stmt);
    $customers = mysqli_stmt_get_result($stmt);

} else {

    $customers = mysqli_query(
        $conn,
        "SELECT * FROM customers ORDER BY id DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Customers</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<link rel="stylesheet" href="../assets/css/customers.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <!-- HEADER -->
    <div class="page-header">
        <div>
            <h1>Customers</h1>
            <p>View and manage your customer information.</p>
        </div>

        <button class="add-btn" onclick="toggleForm()">
            <i class="fa-solid fa-plus"></i>
            Add Customer
        </button>
    </div>

    <!-- ALERTS -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert">
            <?= $_GET['success'] === 'added'
                ? 'Customer added successfully!'
                : 'Customer deleted successfully!' ?>
        </div>
    <?php endif; ?>

    <?php if ($message !== ""): ?>
        <div class="alert error-message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- SUMMARY -->
    <div class="summary-grid">

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <h2><?= $totalCustomers ?></h2>
                <p>Total Customers</p>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <div>
                <h2><?= $newCustomers ?></h2>
                <p>New Customers (30 Days)</p>
            </div>
        </div>

    </div>

    <!-- ADD CUSTOMER FORM -->
    <div class="add-form" id="addForm">

        <h3>Add New Customer</h3>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Customer Name *</label>
                    <input type="text" name="name"
                           placeholder="Enter customer name"
                           maxlength="100" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email"
                           placeholder="Enter email address">
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone"
                           placeholder="Enter phone number"
                           maxlength="15">
                </div>

                <div class="form-group">
                    <label>Company</label>
                    <input type="text" name="company"
                           placeholder="Enter company name"
                           maxlength="150">
                </div>

                <div class="form-group full-width">
                    <label>Address</label>
                    <textarea name="address"
                              placeholder="Enter address"></textarea>
                </div>

            </div>

            <button type="submit" name="add_customer" class="save-btn">
                Save Customer
            </button>

            <button type="button" class="cancel-btn"
                    onclick="toggleForm()">
                Cancel
            </button>

        </form>
    </div>

    <!-- CUSTOMER LIST -->
    <div class="customer-panel">

        <div class="panel-header">
            <h3>Customer List</h3>

            <form method="GET" class="search-form">
                <input type="text"
                       name="search"
                       placeholder="Search customers..."
                       value="<?= htmlspecialchars($search) ?>">

                <button type="submit">
                    <i class="fa-solid fa-search"></i>
                </button>
            </form>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Company</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($customers && mysqli_num_rows($customers) > 0): ?>

                    <?php while ($customer = mysqli_fetch_assoc($customers)): ?>

                        <tr>
                            <td>
                                <div class="customer-info">
                                    <div class="avatar">
                                        <?= htmlspecialchars(strtoupper(substr($customer['name'], 0, 1))) ?>
                                    </div>

                                    <div>
                                        <strong>
                                            <?= htmlspecialchars($customer['name']) ?>
                                        </strong>

                                        <small>
                                            <?= htmlspecialchars($customer['email'] ?? '') ?>
                                        </small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <?= htmlspecialchars($customer['phone'] ?? '') ?>
                            </td>

                            <td class="company-name">
                                <?= htmlspecialchars($customer['company'] ?? '-') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($customer['address'] ?? '-') ?>
                            </td>

                            <td>
                                <div class="action-buttons">

                                    <a href="view_customer.php?id=<?= (int)$customer['id'] ?>"
                                       class="view-btn" title="View">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>

                                    <a href="edit_customer.php?id=<?= (int)$customer['id'] ?>"
                                       class="edit-btn" title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this customer?');">

                                        <input type="hidden"
                                               name="customer_id"
                                               value="<?= (int)$customer['id'] ?>">

                                        <button type="submit"
                                                name="delete_customer"
                                                class="delete-btn"
                                                title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty-message">
                            No customers found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

</div>

<script>
function toggleForm() {
    const form = document.getElementById("addForm");
    form.classList.toggle("show");

    if (form.classList.contains("show")) {
        form.scrollIntoView({ behavior: "smooth" });
    }
}
</script>

</body>
</html>
