<?php
session_start();
require_once "../config/db.php";

/* Must be logged in */
if (!isset($_SESSION["user_id"])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$user_id = $_SESSION["user_id"];

/* Upcoming appointments */
$upcoming = $conn->prepare(
    "SELECT 
        a.appointment_id,
        s.service_name,
        u.full_name AS therapist,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status
     FROM appointments a
     JOIN services s ON a.service_id = s.service_id
     JOIN users u ON a.therapist_id = u.user_id
     WHERE a.user_id = ?
       AND a.status IN ('pending','confirmed')
     ORDER BY a.appointment_date, a.start_time"
);
$upcoming->bind_param("i", $user_id);
$upcoming->execute();
$upcoming_result = $upcoming->get_result();

$upcoming_list = [];
while ($row = $upcoming_result->fetch_assoc()) {
    $upcoming_list[] = $row;
}
$upcoming->close();

/* Past appointments */
$past = $conn->prepare(
    "SELECT 
        a.appointment_id,
        s.service_name,
        u.full_name AS therapist,
        a.appointment_date,
        a.start_time,
        a.end_time,
        a.status
     FROM appointments a
     JOIN services s ON a.service_id = s.service_id
     JOIN users u ON a.therapist_id = u.user_id
     WHERE a.user_id = ?
       AND a.status IN ('completed','canceled')
     ORDER BY a.appointment_date DESC"
);
$past->bind_param("i", $user_id);
$past->execute();
$past_result = $past->get_result();

$past_list = [];
while ($row = $past_result->fetch_assoc()) {
    $past_list[] = $row;
}
$past->close();

echo json_encode([
    "status" => "success",
    "upcoming" => $upcoming_list,
    "past" => $past_list
]);

$conn->close();
?>
