<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "logged_in" => false
    ]);
    exit;
}

echo json_encode([
    "logged_in" => true,
    "role" => $_SESSION["role"]
]);
?>
