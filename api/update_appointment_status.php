<?php
session_start();
require_once "../config/db.php";

/* Must be logged in */
if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

/* Only admin or therapist can update status */
if (!in_array($_SESSION["role"], ["admin", "therapist"])) {
    echo json_encode(["status" => "error", "message" => "Access denied"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$appointment_id = intval($_POST["appointment_id"] ?? 0);
$new_status     = $_POST["new_status"] ?? "";

$allowed_status = ["pending", "confirmed", "completed", "canceled"];

if ($appointment_id <= 0 || !in_array($new_status, $allowed_status)) {
    echo json_encode(["status" => "error", "message" => "Invalid parameters"]);
    exit;
}

/* Get current appointment status */
$stmt = $conn->prepare(
    "SELECT status FROM appointments WHERE appointment_id = ?"
);
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Appointment not found"]);
    exit;
}

$row = $result->fetch_assoc();
$current_status = $row["status"];

/* Business logic for transitions */
$valid_transitions = [
    "pending"   => ["confirmed", "canceled"],
    "confirmed" => ["completed", "canceled"],
    "completed" => [],
    "canceled"  => []
];

if (!in_array($new_status, $valid_transitions[$current_status])) {
    echo json_encode([
        "status"  => "error",
        "message" => "Invalid status transition"
    ]);
    exit;
}

/* Update status */
$update = $conn->prepare(
    "UPDATE appointments SET status = ? WHERE appointment_id = ?"
);
$update->bind_param("si", $new_status, $appointment_id);

if ($update->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Status updated successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Status update failed"
    ]);
}

$update->close();
$stmt->close();
$conn->close();
?>
