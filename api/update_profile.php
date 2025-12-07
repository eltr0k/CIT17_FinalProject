<?php
session_start();
require_once "../config/db.php";

/* User must be logged in */
if (!isset($_SESSION["user_id"])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

$user_id      = $_SESSION["user_id"];
$full_name    = trim($_POST["full_name"] ?? "");
$email        = trim($_POST["email"] ?? "");
$phone_number = trim($_POST["phone_number"] ?? "");

/* Basic validation */
if ($full_name === "" || $email === "") {
    echo json_encode(["status" => "error", "message" => "Name and email are required"]);
    exit;
}

/* Prevent email collision with other users */
$check = $conn->prepare(
    "SELECT user_id FROM users WHERE email = ? AND user_id != ?"
);
$check->bind_param("si", $email, $user_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Email already in use"]);
    exit;
}
$check->close();

/* Update user profile */
$stmt = $conn->prepare(
    "UPDATE users
     SET full_name = ?, email = ?, phone_number = ?
     WHERE user_id = ?"
);

$stmt->bind_param(
    "sssi",
    $full_name,
    $email,
    $phone_number,
    $user_id
);

if ($stmt->execute()) {
    /* Update session values too */
    $_SESSION["full_name"] = $full_name;
    $_SESSION["email"]     = $email;

    echo json_encode(["status" => "success", "message" => "Profile updated successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Profile update failed"]);
}

$stmt->close();
$conn->close();
?>
