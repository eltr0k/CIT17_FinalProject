<?php
session_start();
require_once "../config/db.php";

/* Admin only */
if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    echo json_encode(["status" => "error", "message" => "Admin access only"]);
    exit;
}

$sql = "
SELECT 
    a.appointment_id,
    c.full_name AS customer,
    t.full_name AS therapist,
    s.service_name,
    a.appointment_date,
    a.start_time,
    a.end_time,
    a.status
FROM appointments a
JOIN users c ON a.user_id = c.user_id
JOIN users t ON a.therapist_id = t.user_id
JOIN services s ON a.service_id = s.service_id
ORDER BY a.appointment_date DESC, a.start_time DESC
";

$result = $conn->query($sql);

$appointments = [];

while ($row = $result->fetch_assoc()) {
    $appointments[] = $row;
}

echo json_encode([
    "status" => "success",
    "appointments" => $appointments
]);

$conn->close();
?>
