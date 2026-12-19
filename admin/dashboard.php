
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// Check table exists
function tableExists($conn, $table) {
    $table = mysqli_real_escape_string($conn, $table);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    return $result && mysqli_num_rows($result) > 0;
}

// Get table count
function getCount($conn, $table) {
    if (!tableExists($conn, $table)) {
        return 0;
    }

    $result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return (int)$row['total'];
    }

    return 0;
}

// Dashboard counts
$totalCustomers = getCount($conn, 'customers');
$totalLeads = getCount($conn, 'leads');
$totalSales = getCount($conn, 'sales');
$totalTasks = getCount($conn, 'tasks');
$totalUsers = getCount($conn, 'users');

// Pending tasks
$pendingTasks = 0;

if (tableExists($conn, 'tasks')) {
    $columns = mysqli_query($conn, "SHOW COLUMNS FROM tasks");
    $hasStatus = false;

    if ($columns) {
        while ($column = mysqli_fetch_assoc($columns)) {
            if ($column['Field'] === 'status') {
                $hasStatus = true;
                break;
            }
        }
    }

    if ($hasStatus) {
        $result = mysqli_query(
            $conn,
            "SELECT COUNT(*) AS total FROM tasks
             WHERE LOWER(status) IN ('pending', 'in progress')"
        );

        if ($result) {
            $row = mysqli_fetch_assoc($result);
            $pendingTasks = (int)$row['total'];
        }
    }
}

// User role counts
$adminCount = 0;
$managerCount = 0;
$employeeCount = 0;

if (tableExists($conn, 'users')) {
    $roleResult = mysqli_query(
        $conn,
        "SELECT role, COUNT(*) AS total FROM users GROUP BY role"
    );

    if ($roleResult) {
        while ($row = mysqli_fetch_assoc($roleResult)) {
            if ($row['role'] === 'admin') {
                $adminCount = (int)$row['total'];
            } elseif ($row['role'] === 'manager') {
                $managerCount = (int)$row['total'];
            } elseif ($row['role'] === 'employee') {
                $employeeCount = (int)$row['total'];
            }
        }
    }
}

$adminPercent = $totalUsers > 0 ? ($adminCount / $totalUsers) * 100 : 0;
$managerPercent = $totalUsers > 0 ? ($managerCount / $totalUsers) * 100 : 0;
$employeePercent = $totalUsers > 0 ? ($employeeCount / $totalUsers) * 100 : 0;

// Recent users
$recentUsers = [];

if (tableExists($conn, 'users')) {
    $recentResult = mysqli_query(
        $conn,
        "SELECT name, created_at FROM users
         ORDER BY created_at DESC LIMIT 5"
    );

    if ($recentResult) {
        while ($row = mysqli_fetch_assoc($recentResult)) {
            $recentUsers[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CRM Dashboard</title>

    <!-- Font Awesome -->
    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <!-- Header -->
    <div class="topbar">
        <div>
            <h1>Dashboard</h1>
            <p>Welcome back! Here's your CRM overview.</p>
        </div>

        <div class="admin-icon">
            <i class="fa-solid fa-user-shield"></i>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="dashboard-stats">

        <div class="stat-card">
            <div class="stat-icon customers-icon">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <h2><?= $totalCustomers ?></h2>
                <p>Total Customers</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon leads-icon">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <div>
                <h2><?= $totalLeads ?></h2>
                <p>Total Leads</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon sales-icon">
                <i class="fa-solid fa-money-bill-1"></i>
            </div>
            <div>
                <h2><?= $totalSales ?></h2>
                <p>Total Sales</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon tasks-icon">
                <i class="fa-solid fa-list-check"></i>
            </div>
            <div>
                <h2><?= $pendingTasks ?></h2>
                <p>Pending Tasks</p>
            </div>
        </div>

    </div>

    <!-- Charts -->
    <div class="dashboard-charts">

        <div class="panel">
            <h3>
                <i class="fa-solid fa-chart-line"></i>
                Sales Overview
            </h3>

            <div class="sales-placeholder">
                <i class="fa-solid fa-chart-column"></i>
                <p>Sales chart will appear here.</p>
                <small>Requires your sales table date and amount columns.</small>
            </div>
        </div>

        <div class="panel">
            <h3>
                <i class="fa-solid fa-chart-pie"></i>
                User Role Distribution
            </h3>

            <div class="role-content">

                <div class="donut"
                    style="
                        --admin-percent: <?= $adminPercent ?>%;
                        --manager-end: <?= $adminPercent + $managerPercent ?>%;
                    ">

                    <div class="donut-inner">
                        <strong><?= $totalUsers ?></strong>
                        <span>Total Users</span>
                    </div>

                </div>

                <div class="role-legend">

                    <div class="legend-item">
                        <span class="legend-dot admin-dot"></span>
                        Admin (<?= $adminCount ?>)
                    </div>

                    <div class="legend-item">
                        <span class="legend-dot manager-dot"></span>
                        Manager (<?= $managerCount ?>)
                    </div>

                    <div class="legend-item">
                        <span class="legend-dot employee-dot"></span>
                        Employee (<?= $employeeCount ?>)
                    </div>

                </div>
            </div>
        </div>

    </div>

    <!-- Recent Users and Quick Actions -->
    <div class="dashboard-bottom">

        <div class="panel">
            <h3>
                <i class="fa-solid fa-clock-rotate-left"></i>
                Recent Users
            </h3>

            <?php if (!empty($recentUsers)): ?>

                <?php foreach ($recentUsers as $user): ?>

                    <div class="activity-item">

                        <div class="activity-icon">
                            <i class="fa-solid fa-user"></i>
                        </div>

                        <div class="activity-info">

                            <p>
                                <strong>
                                    <?= htmlspecialchars($user['name']) ?>
                                </strong>
                                was added
                            </p>

                            <small>
                                <?= htmlspecialchars($user['created_at']) ?>
                            </small>

                        </div>
                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty-message">
                    No recent users found.
                </p>

            <?php endif; ?>

        </div>

        <div class="panel">
            <h3>
                <i class="fa-solid fa-bolt"></i>
                Quick Actions
            </h3>

            <div class="quick-actions">

                <a href="users.php">
                    <i class="fa-solid fa-user-plus"></i>
                    Manage Users
                </a>

                <a href="messages.php">
                    <i class="fa-solid fa-envelope"></i>
                    View Messages
                </a>

                <a href="products.php">
                    <i class="fa-solid fa-box"></i>
                    Manage Products
                </a>

                <a href="tasks.php">
                    <i class="fa-solid fa-list-check"></i>
                    Manage Tasks
                </a>

            </div>
        </div>

    </div>

</div>

</body>
</html>
