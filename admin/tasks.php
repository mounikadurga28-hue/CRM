
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$message = "";
$error = "";

// ADD TASK
if (isset($_POST['add_task'])) {

    $employee_id = (int)($_POST['employee_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $due_date = !empty($_POST['due_date'])
        ? $_POST['due_date']
        : null;

    if ($employee_id <= 0 || $title === '') {
        $error = "Please select an employee and enter task title.";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO tasks
            (employee_id, title, description, due_date)
            VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "isss",
            $employee_id,
            $title,
            $description,
            $due_date
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: tasks.php?success=added");
            exit;
        } else {
            $error = "Task could not be added: " . mysqli_error($conn);
        }

        mysqli_stmt_close($stmt);
    }
}

// UPDATE TASK STATUS
if (isset($_POST['update_status'])) {

    $task_id = (int)($_POST['task_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $allowed_status = [
        'pending',
        'in_progress',
        'completed'
    ];

    if (
        $task_id > 0 &&
        in_array($status, $allowed_status, true)
    ) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE tasks SET status = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $status,
            $task_id
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: tasks.php?success=updated");
            exit;
        } else {
            $error = "Status update failed.";
        }

        mysqli_stmt_close($stmt);
    }
}

// DELETE TASK
if (isset($_POST['delete_task'])) {

    $task_id = (int)($_POST['task_id'] ?? 0);

    if ($task_id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM tasks WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $task_id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: tasks.php?success=deleted");
            exit;
        } else {
            $error = "Task could not be deleted.";
        }

        mysqli_stmt_close($stmt);
    }
}

// SUCCESS MESSAGE
if (isset($_GET['success'])) {

    if ($_GET['success'] === 'added') {
        $message = "Task added successfully!";
    } elseif ($_GET['success'] === 'updated') {
        $message = "Task status updated successfully!";
    } elseif ($_GET['success'] === 'deleted') {
        $message = "Task deleted successfully!";
    }
}

// GET EMPLOYEES
$employees = mysqli_query(
    $conn,
    "SELECT e.id, u.name AS employee_name
     FROM employees e
     INNER JOIN users u ON e.user_id = u.id
     ORDER BY u.name ASC"
);

if (!$employees) {
    die("Employee query failed: " . mysqli_error($conn));
}

// GET TASKS
$tasks = mysqli_query(
    $conn,
    "SELECT t.*, u.name AS employee_name
     FROM tasks t
     INNER JOIN employees e ON t.employee_id = e.id
     INNER JOIN users u ON e.user_id = u.id
     ORDER BY t.id DESC"
);

if (!$tasks) {
    die("Task query failed: " . mysqli_error($conn));
}

// SUMMARY COUNTS
$total_tasks = mysqli_num_rows(mysqli_query(
    $conn,
    "SELECT id FROM tasks"
));

$pending_tasks = mysqli_num_rows(mysqli_query(
    $conn,
    "SELECT id FROM tasks WHERE status = 'pending'"
));

$progress_tasks = mysqli_num_rows(mysqli_query(
    $conn,
    "SELECT id FROM tasks WHERE status = 'in_progress'"
));

$completed_tasks = mysqli_num_rows(mysqli_query(
    $conn,
    "SELECT id FROM tasks WHERE status = 'completed'"
));
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CRM - Task Management</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6fa;
    color: #26344a;
}

.main-content {
    margin-left: 250px;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h2 {
    font-size: 25px;
    margin-bottom: 7px;
}

.header p {
    color: #8994a5;
    font-size: 14px;
}

.summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 20px;
    border-radius: 9px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
}

.summary-card p {
    color: #8994a5;
    font-size: 14px;
}

.summary-card h2 {
    margin-top: 12px;
    font-size: 27px;
    color: #2878c7;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
    margin-bottom: 25px;
}

.card h3 {
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 13px;
    font-weight: bold;
    color: #526176;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #dce2ea;
    border-radius: 6px;
    outline: none;
    font-size: 14px;
    font-family: Arial, sans-serif;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #2878c7;
}

.form-group textarea {
    min-height: 90px;
    resize: vertical;
}

.add-btn {
    margin-top: 20px;
    background: #2878c7;
    color: white;
    border: none;
    padding: 11px 22px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
}

.add-btn:hover {
    background: #1d65a9;
}

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.search {
    padding: 10px 13px;
    border: 1px solid #dce2ea;
    border-radius: 6px;
    outline: none;
    width: 240px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #f3f6fa;
    color: #526176;
    padding: 14px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 13px;
    border-bottom: 1px solid #edf0f4;
    font-size: 13px;
    color: #526176;
}

tr:hover td {
    background: #fafcff;
}

.task-title {
    font-weight: bold;
    color: #26344a;
}

.status-form {
    display: flex;
    gap: 6px;
    align-items: center;
}

.status-form select {
    padding: 7px;
    border: 1px solid #dce2ea;
    border-radius: 5px;
    font-size: 12px;
}

.update-btn {
    background: #2878c7;
    color: white;
    border: none;
    padding: 7px 10px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 11px;
}

.delete-btn {
    background: #fff0f0;
    color: #d33;
    border: none;
    padding: 8px 11px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 12px;
}

.alert-success {
    background: #e8f7ee;
    color: #21834a;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.alert-error {
    background: #fff0f0;
    color: #c62828;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

@media(max-width: 1000px) {
    .summary {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 768px) {
    .main-content {
        margin-left: 0;
        padding: 18px;
    }

    .summary {
        grid-template-columns: 1fr 1fr;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .search {
        width: 100%;
    }
}
</style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <div class="header">
        <h2>Task Management</h2>
        <p>Create, assign and manage employee tasks.</p>
    </div>

    <?php if ($message !== '') { ?>
        <div class="alert-success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php } ?>

    <?php if ($error !== '') { ?>
        <div class="alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php } ?>

    <!-- SUMMARY CARDS -->
    <div class="summary">

        <div class="summary-card">
            <p>Total Tasks</p>
            <h2><?= $total_tasks ?></h2>
        </div>

        <div class="summary-card">
            <p>Pending Tasks</p>
            <h2><?= $pending_tasks ?></h2>
        </div>

        <div class="summary-card">
            <p>In Progress</p>
            <h2><?= $progress_tasks ?></h2>
        </div>

        <div class="summary-card">
            <p>Completed</p>
            <h2><?= $completed_tasks ?></h2>
        </div>

    </div>

    <!-- ADD TASK FORM -->
    <div class="card">

        <h3>Add New Task</h3>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label>Task Title</label>
                    <input
                        type="text"
                        name="title"
                        maxlength="150"
                        placeholder="Enter task title"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Assign Employee</label>

                    <select name="employee_id" required>
                        <option value="">Select Employee</option>

                        <?php while ($emp = mysqli_fetch_assoc($employees)) { ?>
                            <option value="<?= (int)$emp['id'] ?>">
                                <?= htmlspecialchars($emp['employee_name']) ?>
                            </option>
                        <?php } ?>

                    </select>
                </div>

                <div class="form-group full">
                    <label>Description</label>
                    <textarea
                        name="description"
                        placeholder="Enter task description"
                    ></textarea>
                </div>

                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date">
                </div>

            </div>

            <button type="submit" name="add_task" class="add-btn">
                + Add Task
            </button>

        </form>

    </div>

    <!-- ALL TASKS -->
    <div class="card">

        <div class="top-bar">
            <h3>All Tasks</h3>

            <input
                type="text"
                id="search"
                class="search"
                placeholder="Search tasks..."
            >
        </div>

        <div class="table-wrap">

            <table id="taskTable">

                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Task Title</th>
                        <th>Employee</th>
                        <th>Description</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($tasks) > 0) { ?>

                    <?php $serial_number = 1; ?>

                    <?php while ($row = mysqli_fetch_assoc($tasks)) { ?>

                    <tr>

                        <td><?= $serial_number++ ?></td>

                        <td class="task-title">
                            <?= htmlspecialchars($row['title']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['employee_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['description'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['due_date'] ?? '-') ?>
                        </td>

                        <td>

                            <form method="POST" class="status-form">

                                <input
                                    type="hidden"
                                    name="task_id"
                                    value="<?= (int)$row['id'] ?>"
                                >

                                <select name="status">

                                    <option value="pending"
                                        <?= $row['status'] === 'pending' ? 'selected' : '' ?>>
                                        Pending
                                    </option>

                                    <option value="in_progress"
                                        <?= $row['status'] === 'in_progress' ? 'selected' : '' ?>>
                                        In Progress
                                    </option>

                                    <option value="completed"
                                        <?= $row['status'] === 'completed' ? 'selected' : '' ?>>
                                        Completed
                                    </option>

                                </select>

                                <button
                                    type="submit"
                                    name="update_status"
                                    class="update-btn"
                                >
                                    Update
                                </button>

                            </form>

                        </td>

                        <td>

                            <form
                                method="POST"
                                onsubmit="return confirm('Are you sure you want to delete this task?');"
                            >

                                <input
                                    type="hidden"
                                    name="task_id"
                                    value="<?= (int)$row['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_task"
                                    class="delete-btn"
                                >
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="7" style="text-align:center;padding:25px;">
                            No tasks found.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>
const search = document.getElementById('search');

search.addEventListener('input', function() {

    const value = this.value.toLowerCase();

    document.querySelectorAll('#taskTable tbody tr').forEach(row => {

        row.style.display =
            row.innerText.toLowerCase().includes(value)
            ? ''
            : 'none';

    });

});
</script>

</body>
</html>
