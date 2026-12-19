
<?php
session_start();

require_once __DIR__ . '/../config/config.php';

// ADMIN LOGIN CHECK
if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_role'] ?? '') !== 'admin'
) {
    header("Location: login.php");
    exit;
}

$message = "";

// DELETE FOLLOW-UP
if (isset($_POST['delete_followup'])) {

    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM followups WHERE id = ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $id);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: followups.php?msg=deleted");
                exit;
            }

            $message = "Unable to delete follow-up: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $message = "Database error while deleting.";
        }
    } else {
        $message = "Invalid follow-up ID.";
    }
}

// ADD FOLLOW-UP
if (isset($_POST['add_followup'])) {

    $lead_id = (int)($_POST['lead_id'] ?? 0);
    $employee_id = (int)($_POST['employee_id'] ?? 0);
    $raw_date = trim($_POST['followup_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $status = $_POST['status'] ?? '';

    $date_object = DateTime::createFromFormat('Y-m-d\TH:i', $raw_date);

    if (
        $lead_id > 0 &&
        $employee_id > 0 &&
        in_array($status, ['pending', 'completed'], true) &&
        $date_object &&
        $date_object->format('Y-m-d\TH:i') === $raw_date
    ) {

        $followup_date = $date_object->format('Y-m-d H:i:s');

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO followups
            (lead_id, employee_id, followup_date, notes, status)
            VALUES (?, ?, ?, ?, ?)"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "iisss",
                $lead_id,
                $employee_id,
                $followup_date,
                $notes,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: followups.php?msg=added");
                exit;
            }

            $message = "Add failed: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $message = "Database error while adding follow-up.";
        }

    } else {
        $message = "Please select valid lead, employee, date and status.";
    }
}

// UPDATE FOLLOW-UP
if (isset($_POST['update_followup'])) {

    $id = (int)($_POST['id'] ?? 0);
    $lead_id = (int)($_POST['lead_id'] ?? 0);
    $employee_id = (int)($_POST['employee_id'] ?? 0);
    $raw_date = trim($_POST['followup_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $status = $_POST['status'] ?? '';

    $date_object = DateTime::createFromFormat('Y-m-d\TH:i', $raw_date);

    if (
        $id > 0 &&
        $lead_id > 0 &&
        $employee_id > 0 &&
        in_array($status, ['pending', 'completed'], true) &&
        $date_object &&
        $date_object->format('Y-m-d\TH:i') === $raw_date
    ) {

        $followup_date = $date_object->format('Y-m-d H:i:s');

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE followups
             SET lead_id = ?,
                 employee_id = ?,
                 followup_date = ?,
                 notes = ?,
                 status = ?
             WHERE id = ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "iisssi",
                $lead_id,
                $employee_id,
                $followup_date,
                $notes,
                $status,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: followups.php?msg=updated");
                exit;
            }

            $message = "Update failed: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $message = "Database error while updating.";
        }

    } else {
        $message = "Please enter valid follow-up details.";
    }
}

// SUCCESS MESSAGES
if (isset($_GET['msg'])) {

    $messages = [
        'added' => 'Follow-up added successfully!',
        'updated' => 'Follow-up updated successfully!',
        'deleted' => 'Follow-up deleted successfully!'
    ];

    $message = $messages[$_GET['msg']] ?? '';
}

// GET LEADS
$leads = mysqli_query(
    $conn,
    "SELECT l.id, c.name AS customer_name
     FROM leads l
     INNER JOIN customers c ON l.customer_id = c.id
     ORDER BY l.id DESC"
);

// GET EMPLOYEES
$employees = mysqli_query(
    $conn,
    "SELECT e.id, u.name AS employee_name
     FROM employees e
     INNER JOIN users u ON e.user_id = u.id
     ORDER BY e.id DESC"
);

// EDIT DATA
$edit_data = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    if ($edit_id > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM followups WHERE id = ?"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $edit_id);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $edit_data = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);
        }
    }
}

// SEARCH AND FILTER
$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? '';

$sql = "SELECT
            f.*,
            c.name AS customer_name,
            u.name AS employee_name
        FROM followups f
        INNER JOIN leads l ON f.lead_id = l.id
        INNER JOIN customers c ON l.customer_id = c.id
        INNER JOIN employees e ON f.employee_id = e.id
        INNER JOIN users u ON e.user_id = u.id
        WHERE 1=1";

if ($search !== '') {
    $sql .= " AND (
        c.name LIKE ?
        OR u.name LIKE ?
        OR f.notes LIKE ?
    )";
}

if (in_array($filter, ['pending', 'completed'], true)) {
    $sql .= " AND f.status = ?";
}

$sql .= " ORDER BY f.id DESC";

$stmt = mysqli_prepare($conn, $sql);
$followups = false;

if ($stmt) {

    if ($search !== '' && in_array($filter, ['pending', 'completed'], true)) {

        $search_value = "%$search%";

        mysqli_stmt_bind_param(
            $stmt,
            "ssss",
            $search_value,
            $search_value,
            $search_value,
            $filter
        );

    } elseif ($search !== '') {

        $search_value = "%$search%";

        mysqli_stmt_bind_param(
            $stmt,
            "sss",
            $search_value,
            $search_value,
            $search_value
        );

    } elseif (in_array($filter, ['pending', 'completed'], true)) {

        mysqli_stmt_bind_param($stmt, "s", $filter);
    }

    if (mysqli_stmt_execute($stmt)) {
        $followups = mysqli_stmt_get_result($stmt);
    } else {
        $message = "Unable to load follow-up records.";
    }

} else {
    $message = "Database query preparation failed.";
}

// SUMMARY COUNTS
$total_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM followups"
);

$pending_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM followups WHERE status = 'pending'"
);

$completed_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM followups WHERE status = 'completed'"
);

$total = $total_result
    ? (int)mysqli_fetch_assoc($total_result)['total']
    : 0;

$pending = $pending_result
    ? (int)mysqli_fetch_assoc($pending_result)['total']
    : 0;

$completed = $completed_result
    ? (int)mysqli_fetch_assoc($completed_result)['total']
    : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Follow-up Management</title>

    <!-- CORRECT CSS PATH -->
    <link rel="stylesheet" href="../assets/css/followups.css">
</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-content">

    <div class="container">

        <h2>Follow-up Management</h2>

        <?php if ($message !== ''): ?>
            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- SUMMARY CARDS -->
        <div class="cards">

            <div class="card">
                <p>Total Follow-ups</p>
                <h2><?= $total ?></h2>
            </div>

            <div class="card">
                <p>Pending Follow-ups</p>
                <h2><?= $pending ?></h2>
            </div>

            <div class="card">
                <p>Completed Follow-ups</p>
                <h2><?= $completed ?></h2>
            </div>

        </div>

        <!-- ADD / EDIT FORM -->
        <div class="panel">

            <h3>
                <?= $edit_data ? 'Edit Follow-up' : 'Add New Follow-up' ?>
            </h3>

            <form method="POST" action="followups.php">

                <?php if ($edit_data): ?>
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$edit_data['id'] ?>"
                    >
                <?php endif; ?>

                <div class="form-grid">

                    <div class="form-group">

                        <label>Select Lead / Customer</label>

                        <select name="lead_id" required>
                            <option value="">Select Lead</option>

                            <?php if ($leads): ?>
                                <?php while ($lead = mysqli_fetch_assoc($leads)): ?>
                                    <option
                                        value="<?= (int)$lead['id'] ?>"
                                        <?= (
                                            $edit_data &&
                                            $edit_data['lead_id'] == $lead['id']
                                        ) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($lead['customer_name']) ?>
                                        (Lead #<?= (int)$lead['id'] ?>)
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Select Employee</label>

                        <select name="employee_id" required>
                            <option value="">Select Employee</option>

                            <?php if ($employees): ?>
                                <?php while ($employee = mysqli_fetch_assoc($employees)): ?>
                                    <option
                                        value="<?= (int)$employee['id'] ?>"
                                        <?= (
                                            $edit_data &&
                                            $edit_data['employee_id'] == $employee['id']
                                        ) ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($employee['employee_name']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label>Follow-up Date</label>

                        <input
                            type="datetime-local"
                            name="followup_date"
                            value="<?= (
                                $edit_data && !empty($edit_data['followup_date'])
                            ) ? htmlspecialchars(
                                date('Y-m-d\TH:i', strtotime($edit_data['followup_date']))
                            ) : '' ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Status</label>

                        <select name="status" required>

                            <option
                                value="pending"
                                <?= (
                                    !$edit_data ||
                                    $edit_data['status'] === 'pending'
                                ) ? 'selected' : '' ?>
                            >
                                Pending
                            </option>

                            <option
                                value="completed"
                                <?= (
                                    $edit_data &&
                                    $edit_data['status'] === 'completed'
                                ) ? 'selected' : '' ?>
                            >
                                Completed
                            </option>

                        </select>

                    </div>

                    <div class="form-group full-width">

                        <label>Notes</label>

                        <textarea
                            name="notes"
                            placeholder="Enter follow-up details..."
                        ><?= htmlspecialchars($edit_data['notes'] ?? '') ?></textarea>

                    </div>

                </div>

                <br>

                <?php if ($edit_data): ?>

                    <button type="submit" name="update_followup">
                        Update Follow-up
                    </button>

                    <a href="followups.php" class="btn cancel">
                        Cancel
                    </a>

                <?php else: ?>

                    <button type="submit" name="add_followup">
                        Add Follow-up
                    </button>

                <?php endif; ?>

            </form>

        </div>

        <!-- FOLLOW-UP RECORDS -->
        <div class="panel">

            <h3>Follow-up Records</h3>

            <form method="GET" action="followups.php" class="filters">

                <input
                    type="text"
                    name="search"
                    placeholder="Search customer, employee or notes"
                    value="<?= htmlspecialchars($search) ?>"
                >

                <select name="filter">

                    <option value="">All Status</option>

                    <option
                        value="pending"
                        <?= $filter === 'pending' ? 'selected' : '' ?>
                    >
                        Pending
                    </option>

                    <option
                        value="completed"
                        <?= $filter === 'completed' ? 'selected' : '' ?>
                    >
                        Completed
                    </option>

                </select>

                <button type="submit">Search</button>

                <a href="followups.php" class="btn cancel">
                    Reset
                </a>

            </form>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Employee</th>
                            <th>Follow-up Date</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($followups && mysqli_num_rows($followups) > 0): ?>

                        <?php $serial_number = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($followups)): ?>

                            <tr>

                                <td><?= $serial_number++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['customer_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['employee_name']) ?>
                                </td>

                                <td>
                                    <?= !empty($row['followup_date'])
                                        ? date('d-m-Y h:i A', strtotime($row['followup_date']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['notes'] ?? '') ?>
                                </td>

                                <td>
                                    <span class="status <?= (
                                        $row['status'] === 'completed'
                                    ) ? 'completed' : 'pending' ?>">
                                        <?= htmlspecialchars(ucfirst($row['status'])) ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="actions">

                                        <a
                                            class="btn edit"
                                            href="followups.php?edit=<?= (int)$row['id'] ?>"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="followups.php"
                                            class="delete-form"
                                            onsubmit="return confirm('Are you sure you want to delete this follow-up?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$row['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_followup"
                                                class="btn delete"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-message">
                                No follow-up records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>
