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

$user_id        = $_SESSION["user_id"];
$appointment_id = intval($_POST["appointment_id"] ?? 0);
$new_date       = $_POST["appointment_date"] ?? "";
$new_start_time = $_POST["start_time"] ?? "";

if ($appointment_id <= 0 || $new_date === "" || $new_start_time === "") {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

/* Get appointment, ensure ownership and status */
$stmt = $conn->prepare(
    "SELECT therapist_id, service_id, status 
     FROM appointments 
     WHERE appointment_id = ? AND user_id = ?"
);
$stmt->bind_param("ii", $appointment_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Appointment not found"]);
    exit;
}

$app = $result->fetch_assoc();
$therapist_id = (int)$app["therapist_id"];
$service_id   = (int)$app["service_id"];
$current_status = $app["status"];

if (!in_array($current_status, ["pending", "confirmed"])) {
    echo json_encode([
        "status" => "error",
        "message" => "Only pending or confirmed appointments can be rescheduled"
    ]);
    exit;
}
$stmt->close();

/* Get service duration */
$svc = $conn->prepare("SELECT duration FROM services WHERE service_id = ?");
$svc->bind_param("i", $service_id);
$svc->execute();
$svc_res = $svc->get_result();

if ($svc_res->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Service not found"]);
    exit;
}

$service = $svc_res->fetch_assoc();
$duration = (int)$service["duration"];
$svc->close();

/* Compute new end time */
$start_ts = strtotime($new_start_time);
$new_end_time = date("H:i:s", $start_ts + ($duration * 60));

/* Check therapist availability on that date (optional but sane) */
$avail = $conn->prepare(
    "SELECT start_time, end_time 
     FROM availability 
     WHERE therapist_id = ? AND date = ?"
);
$avail->bind_param("is", $therapist_id, $new_date);
$avail->execute();
$avail_res = $avail->get_result();

if ($avail_res->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "Therapist is not available on that date"]);
    exit;
}

/* Check that the new slot is within at least one availability block */
$inside_availability = false;
while ($row = $avail_res->fetch_assoc()) {
    $a_start = strtotime($row["start_time"]);
    $a_end   = strtotime($row["end_time"]);

    if ($start_ts >= $a_start && ($start_ts + $duration * 60) <= $a_end) {
        $inside_availability = true;
        break;
    }
}
$avail->close();

if (!$inside_availability) {
    echo json_encode(["status" => "error", "message" => "Selected time is outside therapist availability"]);
    exit;
}

/* Check for conflicts with other appointments (exclude this appointment itself) */
$conf = $conn->prepare(
    "SELECT appointment_id 
     FROM appointments
     WHERE therapist_id = ?
       AND appointment_date = ?
       AND appointment_id != ?
       AND status IN ('pending','confirmed','completed')
       AND (
            (? < end_time) AND
            (? > start_time)
       )"
);
$conf->bind_param("isiis", $therapist_id, $new_date, $appointment_id, $new_start_time, $new_end_time);
$conf->execute();
$conf->store_result();

if ($conf->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Time slot already booked"]);
    exit;
}
$conf->close();

/* Perform update: reset status to pending after reschedule */
$upd = $conn->prepare(
    "UPDATE appointments
     SET appointment_date = ?, start_time = ?, end_time = ?, status = 'pending'
     WHERE appointment_id = ?"
);
$upd->bind_param("sssi", $new_date, $new_start_time, $new_end_time, $appointment_id);

if ($upd->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Appointment rescheduled successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Reschedule failed"
    ]);
}

$upd->close();
$conn->close();
?>
