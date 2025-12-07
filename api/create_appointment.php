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

$user_id     = $_SESSION["user_id"];
$therapist_id = intval($_POST["therapist_id"] ?? 0);
$service_id   = intval($_POST["service_id"] ?? 0);
$date         = $_POST["appointment_date"] ?? "";
$start_time   = $_POST["start_time"] ?? "";

if ($therapist_id <= 0 || $service_id <= 0 || $date === "" || $start_time === "") {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit;
}

/* Get service duration */
$svc = $conn->prepare("SELECT duration FROM services WHERE service_id = ?");
$svc->bind_param("i", $service_id);
$svc->execute();
$svc_result = $svc->get_result();

if ($svc_result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Invalid service"]);
    exit;
}

$service = $svc_result->fetch_assoc();
$duration = intval($service["duration"]);
$svc->close();

/* Compute end time */
$start_ts = strtotime($start_time);
$end_time = date("H:i:s", $start_ts + ($duration * 60));

/* Check for time conflict */
$check = $conn->prepare(
    "SELECT appointment_id 
     FROM appointments
     WHERE therapist_id = ?
       AND appointment_date = ?
       AND status IN ('pending','confirmed','completed')
       AND (
            (? < end_time) AND
            (? > start_time)
       )"
);
$check->bind_param("isss", $therapist_id, $date, $start_time, $end_time);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Time slot already booked"]);
    exit;
}
$check->close();

/* Insert appointment */
$stmt = $conn->prepare(
    "INSERT INTO appointments
     (user_id, therapist_id, service_id, appointment_date, start_time, end_time, status)
     VALUES (?, ?, ?, ?, ?, ?, 'pending')"
);

$stmt->bind_param(
    "iiisss",
    $user_id,
    $therapist_id,
    $service_id,
    $date,
    $start_time,
    $end_time
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Appointment created",
        "appointment_id" => $stmt->insert_id
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Booking failed"]);
}

$stmt->close();
$conn->close();
?>
