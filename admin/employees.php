
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$error = "";

// ADD EMPLOYEE
if (isset($_POST['add_employee'])) {

    $user_id = (int)($_POST['user_id'] ?? 0);
    $phone = trim($_POST['phone'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $joining_date = $_POST['joining_date'] ?? '';
    $status = $_POST['status'] ?? 'active';

    if ($user_id > 0 && $designation !== '' &&
        in_array($status, ['active', 'inactive'], true)) {

        // Check whether user exists
        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE id = ?"
        );

        mysqli_stmt_bind_param($check, "i", $user_id);
        mysqli_stmt_execute($check);

        $check_result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($check_result) > 0) {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO employees
                (user_id, phone, designation, joining_date, status)
                VALUES (?, ?, ?, NULLIF(?, ''), ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "issss",
                $user_id,
                $phone,
                $designation,
                $joining_date,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: employees.php?added=1");
                exit;
            } else {
                $error = "Unable to add employee: " .
                         mysqli_stmt_error($stmt);
            }

        } else {
            $error = "Selected user does not exist.";
        }

    } else {
        $error = "Please select a user and enter designation.";
    }
}


// DELETE EMPLOYEE
if (isset($_POST['delete_employee'])) {

    $id = (int)$_POST['employee_id'];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM employees WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: employees.php?deleted=1");
        exit;
    } else {
        $error = "Unable to delete employee.";
    }
}


// GET USERS
$users = mysqli_query(
    $conn,
    "SELECT id, name, email
     FROM users
     WHERE role = 'employee'
     ORDER BY name ASC"
);

if (!$users) {
    die("Users query failed: " . mysqli_error($conn));
}


// GET EMPLOYEES
$result = mysqli_query(
    $conn,
    "SELECT
        e.id,
        e.user_id,
        e.phone,
        e.designation,
        e.joining_date,
        e.status,
        u.name,
        u.email
     FROM employees e
     LEFT JOIN users u ON e.user_id = u.id
     ORDER BY e.id DESC"
);

if (!$result) {
    die("Employee query failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CRM - Employees</title>

    <link rel="stylesheet" href="../assets/css/employees.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <h1>Employees Management</h1>

    <?php if (isset($_GET['added'])) { ?>
        <p class="message">Employee added successfully!</p>
    <?php } ?>

    <?php if (isset($_GET['deleted'])) { ?>
        <p class="message">Employee deleted successfully!</p>
    <?php } ?>

    <?php if ($error !== '') { ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php } ?>


    <!-- ADD EMPLOYEE -->

    <div class="employee-form">

        <h2>Add New Employee</h2>

        <form method="POST">

            <label>Employee Name / User</label>

            <select name="user_id" required>

                <option value="">Select Employee</option>

                <?php while ($user = mysqli_fetch_assoc($users)) { ?>

                    <option value="<?= (int)$user['id'] ?>">
                        <?= htmlspecialchars($user['name']) ?>
                        - <?= htmlspecialchars($user['email']) ?>
                    </option>

                <?php } ?>

            </select>


            <label>Phone</label>

            <input type="text"
                   name="phone"
                   placeholder="Enter phone number">


            <label>Designation</label>

            <input type="text"
                   name="designation"
                   placeholder="Enter designation"
                   required>


            <label>Joining Date</label>

            <input type="date" name="joining_date">


            <label>Status</label>

            <select name="status">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>


            <button type="submit" name="add_employee">
                Add Employee
            </button>

        </form>

    </div>


    <!-- EMPLOYEE LIST -->

    <div class="table-box">

        <h2>Employees List</h2>

        <div class="table-responsive">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Designation</th>
                    <th>Joining Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php if (mysqli_num_rows($result) > 0) { ?>

                    <?php $serial_number = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                        <tr>

                            <td><?= $serial_number++ ?></td>

                            <td>
                                <?= htmlspecialchars($row['name'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['email'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['phone'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['designation'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['joining_date'] ?? '') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['status'] ?? '') ?>
                            </td>

                            <td>

                                <form method="POST"
                                      class="delete-form"
                                      onsubmit="return confirm('Delete this employee?')">

                                    <input type="hidden"
                                           name="employee_id"
                                           value="<?= (int)$row['id'] ?>">

                                    <button type="submit"
                                            name="delete_employee"
                                            class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="8" class="empty-message">
                            No employees found.
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>
