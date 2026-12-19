
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// ADD PRODUCT
if (isset($_POST['add_product'])) {

    $product_name = trim($_POST['product_name']);
    $price = $_POST['price'];
    $description = trim($_POST['description']);

    if ($product_name !== '' && is_numeric($price) && $price >= 0) {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO products (product_name, price, description)
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sds",
            $product_name,
            $price,
            $description
        );

        mysqli_stmt_execute($stmt);

        header("Location: products.php?added=1");
        exit;
    }
}


// DELETE PRODUCT
if (isset($_GET['delete'])) {

    $id = (int) $_GET['delete'];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM products WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    header("Location: products.php?deleted=1");
    exit;
}


// GET PRODUCTS
$result = mysqli_query(
    $conn,
    "SELECT * FROM products ORDER BY id DESC"
);

if (!$result) {
    die("Products query failed: " . mysqli_error($conn));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CRM - Products</title>

    <link rel="stylesheet" href="../assets/css/products.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <h1>Products Management</h1>


    <!-- SUCCESS MESSAGES -->

    <?php if (isset($_GET['added'])) { ?>

        <p class="message">
            Product added successfully!
        </p>

    <?php } ?>


    <?php if (isset($_GET['deleted'])) { ?>

        <p class="message">
            Product deleted successfully!
        </p>

    <?php } ?>


    <!-- ADD PRODUCT FORM -->

    <div class="product-form">

        <h2>Add New Product</h2>

        <form method="POST">

            <label>Product Name</label>

            <input
                type="text"
                name="product_name"
                placeholder="Enter product name"
                required
            >


            <label>Price</label>

            <input
                type="number"
                name="price"
                placeholder="Enter price"
                min="0"
                step="0.01"
                required
            >


            <label>Description</label>

            <textarea
                name="description"
                placeholder="Enter description"
                rows="4"
            ></textarea>


            <button type="submit" name="add_product">
                Add Product
            </button>

        </form>

    </div>


    <!-- PRODUCTS TABLE -->

    <div class="table-box">

        <h2>Product List</h2>

        <div class="table-responsive">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Description</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>

                </thead>


                <tbody>

                    <?php if (mysqli_num_rows($result) > 0) { ?>

                        <?php $serial_number = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                            <tr>

                                <td>
                                    <?= $serial_number++ ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['product_name']) ?>
                                </td>

                                <td>
                                    ₹<?= htmlspecialchars($row['price']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['description'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['created_at']) ?>
                                </td>

                                <td>

                                    <a
                                        class="edit-link"
                                        href="edit_product.php?id=<?= (int)$row['id'] ?>"
                                    >
                                        Edit
                                    </a>

                                    |

                                    <a
                                        class="delete"
                                        href="products.php?delete=<?= (int)$row['id'] ?>"
                                        onclick="return confirm('Are you sure you want to delete this product?')"
                                    >
                                        Delete
                                    </a>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>

                            <td colspan="6" class="empty-message">
                                No products found.
                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
