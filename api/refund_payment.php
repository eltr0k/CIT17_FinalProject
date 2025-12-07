<?php
session_start();
require_once "../config/db.php";

/* Admin only */
if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    echo json_encode(["status" => "error", "message" => "Admin access only"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$payment_id = intval($_POST["payment_id"] ?? 0);

if ($payment_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid payment ID"]);
    exit;
}

/* Verify payment exists and is paid */
$chk = $conn->prepare(
    "SELECT payment_status FROM payments WHERE payment_id = ?"
);
$chk->bind_param("i", $payment_id);
$chk->execute();
$res = $chk->get_result();

if ($res->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Payment not found"]);
    exit;
}

$row = $res->fetch_assoc();

if ($row["payment_status"] !== "paid") {
    echo json_encode([
        "status" => "error",
        "message" => "Only PAID payments can be refunded"
    ]);
    exit;
}
$chk->close();

/* Perform refund */
$upd = $conn->prepare(
    "UPDATE payments
     SET payment_status = 'refunded'
     WHERE payment_id = ?"
);
$upd->bind_param("i", $payment_id);

if ($upd->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Payment refunded successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Refund failed"
    ]);
}

$upd->close();
$conn->close();
?>
