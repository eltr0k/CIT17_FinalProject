<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    echo "No active session";
    exit;
}

echo "User ID: " . $_SESSION["user_id"] . "<br>";
echo "Name: " . $_SESSION["full_name"] . "<br>";
echo "Role: " . $_SESSION["role"] . "<br>";
echo "Email: " . $_SESSION["email"];
?>
