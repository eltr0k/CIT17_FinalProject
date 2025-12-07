<?php
session_start();
require_once "../config/db.php";

/* Admin only */
if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    echo json_encode(["status" => "error", "message" => "Admin access only"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$therapist_id = intval($_POST["therapist_id"] ?? 0);
$date         = $_POST["date"] ?? "";
$start_time   = $_POST["start_time"] ?? "";
$end_time     = $_POST["end_time"] ?? "";

if ($therapist_id <= 0 || $date === "" || $start_time === "" || $end_time === "") {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

if (strtotime($start_time) >= strtotime($end_time)) {
    echo json_encode(["status" => "error", "message" => "Start time must be before end time"]);
    exit;
}

/* Verify therapist exists */
$chk = $conn->prepare(
    "SELECT user_id FROM users WHERE user_id = ? AND role = 'therapist'"
);
$chk->bind_param("i", $therapist_id);
$chk->execute();
$chk->store_result();

if ($chk->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Therapist not found"]);
    exit;
}
$chk->close();

/* Prevent overlapping availability for same therapist & date */
$overlap = $conn->prepare(
    "SELECT availability_id 
     FROM availability
     WHERE therapist_id = ?
       AND date = ?
       AND (
            (? < end_time) AND
            (? > start_time)
       )"
);
$overlap->bind_param("isss", $therapist_id, $date, $start_time, $end_time);
$overlap->execute();
$overlap->store_result();

if ($overlap->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Availability overlaps with existing schedule"
    ]);
    exit;
}
$overlap->close();

/* Insert availability */
$stmt = $conn->prepare(
    "INSERT INTO availability (therapist_id, date, start_time, end_time)
     VALUES (?, ?, ?, ?)"
);
$stmt->bind_param("isss", $therapist_id, $date, $start_time, $end_time);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Availability added successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to add availability"
    ]);
}

$stmt->close();
$conn->close();
?>
