
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$success = "";
$error = "";

// ADD NEW USER
if (isset($_POST['add_user'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    $allowed_roles = ['admin', 'manager', 'employee'];

    if ($name == "" || $email == "" || $password == "" || $role == "") {
        $error = "Please fill all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } elseif (!in_array($role, $allowed_roles)) {
        $error = "Invalid user role.";
    } else {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $hashed_password,
                $role
            );

            $stmt->execute();
            $success = "User added successfully!";
            $stmt->close();

        } catch (mysqli_sql_exception $e) {
            $error = "Email already exists or user could not be added.";
        }
    }
}

// DELETE USER
if (isset($_POST['delete_user'])) {

    $user_id = (int) $_POST['user_id'];

    if (isset($_SESSION['admin_id']) &&
        $user_id == $_SESSION['admin_id']) {

        $error = "You cannot delete your own account.";

    } else {

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);

        if ($stmt->execute()) {
            $success = "User deleted successfully!";
        } else {
            $error = "Unable to delete user.";
        }

        $stmt->close();
    }
}

// USER COUNTS
$total_users = 0;
$total_admins = 0;
$total_managers = 0;
$total_employees = 0;

$count_query = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(role = 'admin') AS admins,
        SUM(role = 'manager') AS managers,
        SUM(role = 'employee') AS employees
    FROM users
");

if ($count_query) {
    $counts = mysqli_fetch_assoc($count_query);

    $total_users = $counts['total'] ?? 0;
    $total_admins = $counts['admins'] ?? 0;
    $total_managers = $counts['managers'] ?? 0;
    $total_employees = $counts['employees'] ?? 0;
}

// FETCH USERS
$result = mysqli_query(
    $conn,
    "SELECT id, name, email, role, created_at
     FROM users
     ORDER BY id DESC"
);
?>

<?php include 'sidebar.php'; ?>

<div class="main-content users-page">

    <div class="topbar">
        <div class="top-search">
            <span>⌕</span>
            <input type="text" placeholder="Search here...">
        </div>

        <div class="admin-profile">
            <span class="notification">♧</span>
            <div class="profile-circle">A</div>
            <strong>Admin</strong>
        </div>
    </div>

    <div class="page-heading">
        <div>
            <h1>Users Management</h1>
            <p>Manage your system users and permissions</p>
        </div>

        <div class="breadcrumb">Home &nbsp; › &nbsp; Users</div>
    </div>

    <?php if ($success != ""): ?>
        <div class="alert success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error != ""): ?>
        <div class="alert error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- STATISTICS -->
    <div class="stats-container">

        <div class="stat-card blue">
            <div class="stat-icon">♟</div>
            <div>
                <h2><?= $total_users ?></h2>
                <p>Total Users</p>
            </div>
        </div>

        <div class="stat-card green">
            <div class="stat-icon">✓</div>
            <div>
                <h2><?= $total_admins ?></h2>
                <p>Admins</p>
            </div>
        </div>

        <div class="stat-card orange">
            <div class="stat-icon">▣</div>
            <div>
                <h2><?= $total_managers ?></h2>
                <p>Managers</p>
            </div>
        </div>

        <div class="stat-card purple">
            <div class="stat-icon">♙</div>
            <div>
                <h2><?= $total_employees ?></h2>
                <p>Employees</p>
            </div>
        </div>

    </div>

    <!-- ADD USER FORM -->
    <div class="user-form-card">

        <div class="form-heading">
            <h2>♟ &nbsp; Add New User</h2>
            <p>Create a new account for your team</p>
        </div>

        <form method="POST" action="">

            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text"
                           name="name"
                           placeholder="Enter full name"
                           required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email"
                           name="email"
                           placeholder="Enter email address"
                           required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password"
                           name="password"
                           placeholder="Minimum 8 characters"
                           minlength="8"
                           required>
                </div>

                <div class="form-group">
                    <label>Select Role</label>
                    <select name="role" required>
                        <option value="">Choose Role</option>
                        <option value="admin">Admin</option>
                        <option value="manager">Manager</option>
                        <option value="employee">Employee</option>
                    </select>
                </div>

            </div>

            <button type="submit" name="add_user" class="create-btn">
                + Create User
            </button>

        </form>

    </div>

    <!-- USERS TABLE -->
    <div class="users-table-card">

        <div class="table-heading">
            <div>
                <h2>♟ &nbsp; All Users</h2>
                <p>View and manage all system users</p>
            </div>

            <div class="table-filters">
                <input type="text"
                       id="userSearch"
                       placeholder="Search users...">

                <select id="roleFilter">
                    <option value="">All Roles</option>
                    <option value="admin">Admin</option>
                    <option value="manager">Manager</option>
                    <option value="employee">Employee</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">

            <table id="usersTable">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created At</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <tr>
                            <td><?= $row['id'] ?></td>

                            <td>
                                <?= htmlspecialchars($row['name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['email']) ?>
                            </td>

                            <td>
                                <span class="role-badge <?= htmlspecialchars($row['role']) ?>">
                                    <?= ucfirst(htmlspecialchars($row['role'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['created_at']) ?>
                            </td>

                            <td class="action-buttons">

                                <a class="edit-btn"
                                   href="edit_user.php?id=<?= $row['id'] ?>">
                                    ✎ Edit
                                </a>

                                <form method="POST"
                                      action=""
                                      onsubmit="return confirm('Are you sure you want to delete this user?');">

                                    <input type="hidden"
                                           name="user_id"
                                           value="<?= $row['id'] ?>">

                                    <button type="submit"
                                            name="delete_user"
                                            class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="no-data">
                            No users found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="table-footer">
            <p>Users are displayed from your database.</p>
        </div>

    </div>

</div>

<style>

/* MAIN CONTENT */

.users-page {
    background: #f3f6fd;
    min-height: 100vh;
    padding: 0 25px 30px;
    font-family: Arial, sans-serif;
    color: #17243b;
}

/* TOPBAR */

.topbar {
    height: 75px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e1e7f5;
    margin-bottom: 30px;
}

.top-search {
    background: #e8edfb;
    border-radius: 30px;
    padding: 12px 18px;
    width: 350px;
    display: flex;
    gap: 12px;
}

.top-search input {
    border: none;
    outline: none;
    background: transparent;
    width: 100%;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 13px;
}

.notification {
    font-size: 23px;
}

.profile-circle {
    width: 38px;
    height: 38px;
    background: #1764ed;
    color: white;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-weight: bold;
}

/* PAGE HEADING */

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.page-heading h1 {
    font-size: 29px;
    margin: 0 0 8px;
}

.page-heading p,
.table-heading p,
.form-heading p {
    color: #65718d;
    margin: 0;
    font-size: 14px;
}

.breadcrumb {
    background: #e6edfb;
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 14px;
}

/* ALERTS */

.alert {
    padding: 13px 18px;
    border-radius: 8px;
    margin-bottom: 18px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

/* STATISTICS */

.stats-container {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    padding: 20px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    gap: 18px;
    background: white;
    border: 1px solid #e0e7f5;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 30px;
    color: white;
}

.stat-card h2 {
    margin: 0 0 5px;
    font-size: 28px;
}

.stat-card p {
    margin: 0;
    color: #65718d;
}

.blue .stat-icon {
    background: #1764ed;
}

.green .stat-icon {
    background: #20bd5a;
}

.orange .stat-icon {
    background: #ff991c;
}

.purple .stat-icon {
    background: #9148e9;
}

/* ADD USER FORM */

.user-form-card,
.users-table-card {
    background: white;
    border: 1px solid #dce4f7;
    border-radius: 15px;
    padding: 22px;
    margin-bottom: 22px;
}

.form-heading {
    margin-bottom: 22px;
}

.form-heading h2,
.table-heading h2 {
    margin: 0 0 7px;
    font-size: 21px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.form-group label {
    font-weight: 600;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    box-sizing: border-box;
    padding: 14px;
    border: 1px solid #cbd5e8;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #1764ed;
    box-shadow: 0 0 0 3px #1764ed20;
}

.create-btn {
    margin-top: 20px;
    background: #1764ed;
    color: white;
    border: none;
    border-radius: 9px;
    padding: 13px 25px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.create-btn:hover {
    background: #0e4ec4;
}

/* TABLE HEADING */

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 18px;
}

.table-filters {
    display: flex;
    gap: 10px;
}

.table-filters input,
.table-filters select {
    padding: 11px 14px;
    border: 1px solid #cbd5e8;
    border-radius: 9px;
    outline: none;
    background: white;
}

/* TABLE */

.table-responsive {
    overflow-x: auto;
}

#usersTable {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

#usersTable th {
    background: #172f53;
    color: white;
    padding: 15px;
    text-align: left;
    font-size: 14px;
}

#usersTable td {
    padding: 14px;
    border: 1px solid #e0e7f5;
    font-size: 14px;
}

#usersTable tbody tr:hover {
    background: #f5f8ff;
}

/* ROLE BADGES */

.role-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.role-badge.admin {
    background: #dbeafe;
    color: #1d4ed8;
}

.role-badge.manager {
    background: #dcfce7;
    color: #15803d;
}

.role-badge.employee {
    background: #e2e8f0;
    color: #334155;
}

/* ACTION BUTTONS */

.action-buttons {
    display: flex;
    align-items: center;
    gap: 8px;
}

.action-buttons form {
    margin: 0;
}

.edit-btn,
.delete-btn {
    border: none;
    padding: 8px 12px;
    border-radius: 7px;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 12px;
    white-space: nowrap;
}

.edit-btn {
    background: #1764ed;
}

.delete-btn {
    background: #ef4444;
}

.edit-btn:hover {
    background: #0e4ec4;
}

.delete-btn:hover {
    background: #c62828;
}

.no-data {
    text-align: center;
    color: #65718d;
}

.table-footer {
    padding-top: 15px;
    color: #65718d;
    font-size: 13px;
}

/* RESPONSIVE DESIGN */

@media (max-width: 1000px) {
    .stats-container {
        grid-template-columns: repeat(2, 1fr);
    }

    .form-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 650px) {
    .users-page {
        padding: 0 12px 20px;
    }

    .page-heading,
    .table-heading {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .stats-container,
    .form-grid {
        grid-template-columns: 1fr;
    }

    .table-filters {
        width: 100%;
        flex-direction: column;
    }

    .table-filters input,
    .table-filters select {
        width: 100%;
    }

    .top-search {
        width: 180px;
    }
}

</style>

<script>

// SEARCH USERS
const searchInput = document.getElementById("userSearch");
const roleFilter = document.getElementById("roleFilter");
const userRows = document.querySelectorAll("#usersTable tbody tr");

function filterUsers() {

    const searchValue = searchInput.value.toLowerCase();
    const roleValue = roleFilter.value.toLowerCase();

    userRows.forEach(row => {

        const rowText = row.innerText.toLowerCase();
        const roleCell = row.querySelector(".role-badge");

        if (!roleCell) return;

        const userRole = roleCell.innerText.toLowerCase();

        const matchesSearch = rowText.includes(searchValue);
        const matchesRole = roleValue === "" || userRole === roleValue;

        row.style.display =
            matchesSearch && matchesRole ? "" : "none";
    });
}

searchInput.addEventListener("input", filterUsers);
roleFilter.addEventListener("change", filterUsers);

</script>
