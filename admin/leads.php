
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$error = "";

// ADD LEAD
if (isset($_POST['add_lead'])) {

    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $source = trim($_POST['source'] ?? '');
    $status = strtolower(trim($_POST['status'] ?? 'new'));

    $allowed_status = [
        'new',
        'contacted',
        'interested',
        'converted'
    ];

    if (
        $customer_id > 0 &&
        $source !== '' &&
        in_array($status, $allowed_status, true)
    ) {

        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM customers WHERE id = ?"
        );

        mysqli_stmt_bind_param($check, "i", $customer_id);
        mysqli_stmt_execute($check);

        $customer_result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($customer_result) > 0) {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO leads
                (customer_id, employee_id, lead_source, status)
                VALUES (?, NULL, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "iss",
                $customer_id,
                $source,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: leads.php?added=1");
                exit;
            } else {
                $error = "Failed to add lead: " .
                         mysqli_stmt_error($stmt);
            }

        } else {
            $error = "Selected customer does not exist.";
        }

    } else {
        $error = "Please select a customer and enter valid details.";
    }
}


// DELETE LEAD
if (isset($_POST['delete_lead'])) {

    $id = (int)($_POST['lead_id'] ?? 0);

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM leads WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: leads.php?deleted=1");
        exit;
    } else {
        $error = "Unable to delete lead.";
    }
}


// GET CUSTOMERS
$customers = mysqli_query(
    $conn,
    "SELECT id, name, email
     FROM customers
     ORDER BY name ASC"
);

if (!$customers) {
    die("Customer query failed: " . mysqli_error($conn));
}


// GET LEADS
$result = mysqli_query(
    $conn,
    "SELECT
        l.id,
        l.customer_id,
        l.employee_id,
        l.lead_source,
        l.status,
        l.created_at,
        c.name AS customer_name,
        c.email,
        c.phone
     FROM leads l
     LEFT JOIN customers c
     ON l.customer_id = c.id
     ORDER BY l.id DESC"
);

if (!$result) {
    die("Leads query failed: " . mysqli_error($conn));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CRM - Leads</title>

    <link rel="stylesheet" href="../assets/css/leads.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <div class="page-header">
        <h1>Leads Management</h1>
    </div>


    <?php if (isset($_GET['added'])) { ?>

        <p class="message">Lead added successfully!</p>

    <?php } ?>


    <?php if (isset($_GET['deleted'])) { ?>

        <p class="message">Lead deleted successfully!</p>

    <?php } ?>


    <?php if ($error !== '') { ?>

        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php } ?>


    <!-- ADD LEAD FORM -->

    <div class="lead-form">

        <h2>Add New Lead</h2>

        <form method="POST">

            <label>Select Customer</label>

            <select name="customer_id" required>

                <option value="">Select Customer</option>

                <?php while ($customer = mysqli_fetch_assoc($customers)) { ?>

                    <option value="<?= (int)$customer['id'] ?>">

                        <?= htmlspecialchars($customer['name']) ?>
                        -
                        <?= htmlspecialchars($customer['email'] ?? '') ?>

                    </option>

                <?php } ?>

            </select>


            <label>Lead Source</label>

            <select name="source" required>

                <option value="">Select Source</option>
                <option value="Website">Website</option>
                <option value="Contact Form">Contact Form</option>
                <option value="Social Media">Social Media</option>
                <option value="Referral">Referral</option>
                <option value="Other">Other</option>

            </select>


            <label>Lead Status</label>

            <select name="status" required>

                <option value="new">New</option>
                <option value="contacted">Contacted</option>
                <option value="interested">Interested</option>
                <option value="converted">Converted</option>

            </select>


            <button type="submit" name="add_lead">
                Add Lead
            </button>

        </form>

    </div>


    <!-- LEADS TABLE -->

    <div class="table-box">

        <h2>Leads List</h2>

        <div class="table-responsive">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Customer Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Lead Source</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>


                <?php if (mysqli_num_rows($result) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                        <tr>

                            <td>
                                <?= (int)$row['id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['customer_name'] ?? 'Customer unavailable') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['email'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['phone'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['lead_source'] ?? '') ?>
                            </td>

                            <td class="status">
                                <?= htmlspecialchars($row['status'] ?? '') ?>
                            </td>

                            <td>

                                <a class="edit-link"
                                   href="edit_lead.php?id=<?= (int)$row['id'] ?>">
                                    Edit
                                </a>

                                |

                                <form method="POST"
                                      class="delete-form"
                                      onsubmit="return confirm('Delete this lead?')">

                                    <input type="hidden"
                                           name="lead_id"
                                           value="<?= (int)$row['id'] ?>">

                                    <button type="submit"
                                            name="delete_lead"
                                            class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="7" class="empty-message">
                            No leads found.
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
