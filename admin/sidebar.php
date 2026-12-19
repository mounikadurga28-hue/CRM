
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #f4f6f9;
    }

    .sidebar {
        width: 250px;
        height: 100vh;
        background: #172b4d;
        color: white;
        position: fixed;
        top: 0;
        left: 0;
        padding: 20px 15px;
        overflow-y: auto;
    }

    .sidebar h2 {
        text-align: center;
        margin: 5px 0 30px;
        font-size: 23px;
    }

    .sidebar a {
        display: block;
        color: #dce4f0;
        text-decoration: none;
        padding: 13px 15px;
        margin-bottom: 7px;
        border-radius: 6px;
        font-size: 15px;
        transition: 0.3s;
    }

    .sidebar a:hover,
    .sidebar a.active {
        background: #3478f6;
        color: white;
    }

    .main-content {
        margin-left: 250px;
        padding: 25px;
    }
</style>

<div class="sidebar">

    <h2>CRM Admin</h2>

    <a href="dashboard.php"
       class="<?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
        Dashboard
    </a>

    <a href="messages.php"
       class="<?= $currentPage == 'messages.php' ? 'active' : '' ?>">
        Messages
    </a>

    <a href="customers.php"
       class="<?= $currentPage == 'customers.php' ? 'active' : '' ?>">
        Customers
    </a>

    <a href="leads.php"
       class="<?= $currentPage == 'leads.php' ? 'active' : '' ?>">
        Leads
    </a>

    <a href="followups.php"
       class="<?= $currentPage == 'followups.php' ? 'active' : '' ?>">
        Follow-ups
    </a>

    <a href="employees.php"
       class="<?= $currentPage == 'employees.php' ? 'active' : '' ?>">
        Employees
    </a>

    <a href="products.php"
       class="<?= $currentPage == 'products.php' ? 'active' : '' ?>">
        Products
    </a>

    <a href="sales.php"
       class="<?= $currentPage == 'sales.php' ? 'active' : '' ?>">
        Sales
    </a>

    <a href="tasks.php"
       class="<?= $currentPage == 'tasks.php' ? 'active' : '' ?>">
       Tasks
    </a>

    <a href="users.php"
       class="<?= $currentPage == 'users.php' ? 'active' : '' ?>">
        Users
    </a>

    <a href="/sample/logout.php">Logout</a>

</div>
