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
    a.availability_id,
    u.full_name AS therapist,
    a.therapist_id,
    a.date,
    a.start_time,
    a.end_time
FROM availability a
JOIN users u ON a.therapist_id = u.user_id
ORDER BY a.date DESC, a.start_time DESC
";

$result = $conn->query($sql);
$rows = [];

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode([
    "status" => "success",
    "availability" => $rows
]);

$conn->close();
?>
