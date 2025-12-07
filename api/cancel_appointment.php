<?php
session_start();
require_once "../config/db.php";

/* Must be logged in */
if (!isset($_SESSION["user_id"])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$user_id = $_SESSION["user_id"];
$appointment_id = intval($_POST["appointment_id"] ?? 0);

if ($appointment_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid appointment ID"]);
    exit;
}

/* Verify ownership and status */
$check = $conn->prepare(
    "SELECT status FROM appointments 
     WHERE appointment_id = ? AND user_id = ?"
);
$check->bind_param("ii", $appointment_id, $user_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Appointment not found"]);
    exit;
}

$row = $result->fetch_assoc();
$current_status = $row["status"];

if (!in_array($current_status, ["pending", "confirmed"])) {
    echo json_encode([
        "status" => "error",
        "message" => "Only pending or confirmed appointments can be canceled"
    ]);
    exit;
}

/* Cancel appointment */
$update = $conn->prepare(
    "UPDATE appointments SET status = 'canceled' WHERE appointment_id = ?"
);
$update->bind_param("i", $appointment_id);

if ($update->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Appointment canceled successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Cancelation failed"
    ]);
}

$update->close();
$check->close();
$conn->close();
?>
