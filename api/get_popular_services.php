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
    s.service_name,
    COUNT(a.appointment_id) AS total_bookings
FROM appointments a
JOIN services s ON a.service_id = s.service_id
WHERE a.status = 'completed'
GROUP BY a.service_id, s.service_name
ORDER BY total_bookings DESC
";

$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "status" => "success",
    "popular_services" => $data
]);

$conn->close();
?>
