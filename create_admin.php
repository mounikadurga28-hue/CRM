
<?php

require_once __DIR__ . '/config/config.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter valid name and email.";
    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } else {

        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE role = 'admin' LIMIT 1"
        );

        mysqli_stmt_execute($check);
        $result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result) > 0) {

            $message = "Admin account already exists.";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (name, email, password, role)
                 VALUES (?, ?, ?, 'admin')"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $name,
                $email,
                $hashedPassword
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php");
                exit;
            } else {
                $message = "Failed to create admin account. " .
                           mysqli_stmt_error($stmt);
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin</title>
</head>
<body>

<h2>Create CRM Admin Account</h2>

<p>
    <?php echo htmlspecialchars($message); ?>
</p>

<form method="POST">

    <input type="text" name="name"
           placeholder="Admin Name" required>

    <br><br>

    <input type="email" name="email"
           placeholder="Admin Email" required>

    <br><br>

    <input type="password" name="password"
           placeholder="Password" required>

    <br><br>

    <input type="password" name="confirm_password"
           placeholder="Confirm Password" required>

    <br><br>

    <button type="submit">Create Admin</button>

</form>

</body>
</html>
