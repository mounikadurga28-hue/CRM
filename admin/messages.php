
<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$selected_message = null;

// VIEW MESSAGE IN SAME PAGE
if (isset($_GET['id']) && ctype_digit($_GET['id'])) {

    $id = (int) $_GET['id'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM contact_submissions WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $selected_message = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);
}

// GET ALL MESSAGES
$query = "SELECT * FROM contact_submissions ORDER BY id DESC";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

$total_messages = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CRM - Contact Messages</title>

    <link rel="stylesheet" href="../assets/css/messages.css">

</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

    <?php if ($selected_message) { ?>

        <!-- MESSAGE DETAILS -->

        <div class="header">
            <h2>Message Details</h2>
            <p>View complete customer enquiry details.</p>
        </div>

        <div class="card">

            <div class="detail">
                <label>Customer Name</label>
                <p><?= htmlspecialchars($selected_message['name']) ?></p>
            </div>

            <div class="detail">
                <label>Email</label>
                <p><?= htmlspecialchars($selected_message['email']) ?></p>
            </div>

            <div class="detail">
                <label>Phone</label>
                <p><?= htmlspecialchars($selected_message['phone']) ?></p>
            </div>

            <div class="detail">
                <label>Subject</label>
                <p><?= htmlspecialchars($selected_message['subject']) ?></p>
            </div>

            <div class="detail">
                <label>Message</label>

                <div class="message-content">
                    <?= htmlspecialchars($selected_message['message']) ?>
                </div>

            </div>

            <div class="detail">
                <label>Submitted Date</label>
                <p><?= htmlspecialchars($selected_message['created_on']) ?></p>
            </div>

            <a href="messages.php" class="back-btn">
                Back to Messages
            </a>

        </div>

    <?php } elseif (isset($_GET['id'])) { ?>

        <!-- MESSAGE NOT FOUND -->

        <div class="card">

            <h3>Message not found.</h3>

            <a href="messages.php" class="back-btn">
                Back to Messages
            </a>

        </div>

    <?php } else { ?>

        <!-- MESSAGES LIST -->

        <div class="header">

            <h2>Contact Messages</h2>

            <p>Manage and view customer enquiries.</p>

        </div>


        <!-- TOTAL MESSAGES -->

        <div class="summary">

            <p>Total Messages</p>

            <h1><?= $total_messages ?></h1>

        </div>


        <!-- MESSAGES TABLE -->

        <div class="card">

            <div class="top-bar">

                <h3>All Messages</h3>

                <input
                    type="text"
                    class="search"
                    id="search"
                    placeholder="Search messages..."
                >

            </div>


            <div class="table-wrap">

                <table id="messageTable">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php if ($total_messages > 0) { ?>

                        <?php $serial_number = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                            <tr>

                                <td>
                                    <?= $serial_number++ ?>
                                </td>

                                <td class="name">
                                    <?= htmlspecialchars($row['name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['email']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['phone']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['subject']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['created_on']) ?>
                                </td>

                                <td>

                                    <a
                                        class="view-btn"
                                        href="messages.php?id=<?= (int)$row['id'] ?>"
                                    >
                                        View
                                    </a>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>

                            <td colspan="7" class="empty-message">
                                No messages found.
                            </td>

                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    <?php } ?>

</div>


<!-- SEARCH JAVASCRIPT -->

<script>

const search = document.getElementById('search');

if (search) {

    search.addEventListener('input', function() {

        let value = this.value.toLowerCase();

        document.querySelectorAll('#messageTable tbody tr')
        .forEach(row => {

            row.style.display =
                row.innerText.toLowerCase().includes(value)
                ? ''
                : 'none';

        });

    });

}

</script>

</body>
</html>
