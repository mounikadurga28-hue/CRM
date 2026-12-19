<?php
session_start();

$_SESSION = [];

session_destroy();

header("Location: /sample/login.php");
exit;
?>