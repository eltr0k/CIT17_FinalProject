<?php
session_start();
require_once "../config/db.php";

/* Admin only */
if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    echo json_encode(["status" => "error", "message" => "Admin access only"]);
    exit;
}

$result = $conn->query(
    "SELECT 
        p.payment_id,
        p.appointment_id,
        u.full_name AS customer,
        s.service_name,
        p.amount,
        p.payment_method,
        p.payment_status,
        p.transaction_id,
        p.payment_date
     FROM payments p
     JOIN appointments a ON p.appointment_id = a.appointment_id
     JOIN users u ON a.user_id = u.user_id
     JOIN services s ON a.service_id = s.service_id
     ORDER BY p.payment_date DESC"
);

$payments = [];

while ($row = $result->fetch_assoc()) {
    $payments[] = $row;
}

echo json_encode([
    "status" => "success",
    "payments" => $payments
]);

$conn->close();
?>
