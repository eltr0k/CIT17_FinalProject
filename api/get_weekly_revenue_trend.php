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
    DATE(payment_date) AS rev_date,
    SUM(amount) AS daily_total
FROM payments
WHERE payment_status = 'paid'
  AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
GROUP BY DATE(payment_date)
ORDER BY rev_date ASC
";

$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "status" => "success",
    "trend" => $data
]);

$conn->close();
?>
