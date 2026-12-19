
<?php

date_default_timezone_set('Asia/Kolkata');

include('../config/config.php');

$name = mysqli_real_escape_string($conn, $_POST['name']);
$email = mysqli_real_escape_string($conn, $_POST['email']);
$phone = mysqli_real_escape_string($conn, $_POST['phone']);
$subjects = mysqli_real_escape_string($conn, $_POST['subject']);
$message = mysqli_real_escape_string($conn, $_POST['message']);

$date = date("Y-m-d H:i:s");

$insertQry = "INSERT INTO contact_submissions
(name, email, phone, subject, message, created_on,modified_on,status)
VALUES
('$name', '$email', '$phone', '$subjects', '$message', '$date', '$date',1)";

$result = mysqli_query($conn, $insertQry);

if ($result) {
    echo "success";
} else {
    echo "Failed to submit contact form: " . mysqli_error($conn);
}

?>