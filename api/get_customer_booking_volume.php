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
    u.user_id,
    u.full_name AS customer,
    COUNT(a.appointment_id) AS total_bookings
FROM users u
LEFT JOIN appointments a ON u.user_id = a.user_id
WHERE u.role = 'customer'
GROUP BY u.user_id, u.full_name
ORDER BY total_bookings DESC
";

$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "status" => "success",
    "customer_volume" => $data
]);

$conn->close();
?>
