<?php
session_start();
require_once "../config/db.php";

/* Admin only */
if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    echo json_encode(["status" => "error", "message" => "Admin access only"]);
    exit;
}

/* Total revenue from PAID payments */
$totalRes = $conn->query(
    "SELECT IFNULL(SUM(amount), 0) AS total_revenue
     FROM payments
     WHERE payment_status = 'paid'"
);
$totalRow = $totalRes->fetch_assoc();
$totalRevenue = $totalRow["total_revenue"];

/* Weekly revenue (last 7 days) */
$weeklyRes = $conn->query(
    "SELECT IFNULL(SUM(amount), 0) AS weekly_revenue
     FROM payments
     WHERE payment_status = 'paid'
       AND payment_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
);
$weeklyRow = $weeklyRes->fetch_assoc();
$weeklyRevenue = $weeklyRow["weekly_revenue"];

echo json_encode([
    "status" => "success",
    "total_revenue" => $totalRevenue,
    "weekly_revenue" => $weeklyRevenue
]);

$conn->close();
?>
