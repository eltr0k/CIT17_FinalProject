<?php
session_start();
require_once "../config/db.php";

/* Must be logged in */
if (!isset($_SESSION["user_id"])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

$user_id        = $_SESSION["user_id"];
$current_pass   = $_POST["current_password"] ?? "";
$new_pass       = $_POST["new_password"] ?? "";

/* Basic validation */
if ($current_pass === "" || $new_pass === "") {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit;
}

/* Get current hashed password */
$stmt = $conn->prepare(
    "SELECT password FROM users WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

$row = $result->fetch_assoc();

/* Verify old password */
if (!password_verify($current_pass, $row["password"])) {
    echo json_encode(["status" => "error", "message" => "Current password is incorrect"]);
    exit;
}

/* Hash new password */
$new_hashed = password_hash($new_pass, PASSWORD_DEFAULT);

/* Update password */
$update = $conn->prepare(
    "UPDATE users SET password = ? WHERE user_id = ?"
);
$update->bind_param("si", $new_hashed, $user_id);

if ($update->execute()) {
    echo json_encode(["status" => "success", "message" => "Password updated successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Password update failed"]);
}

$update->close();
$stmt->close();
$conn->close();
?>
