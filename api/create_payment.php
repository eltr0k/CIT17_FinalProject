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

$appointment_id = intval($_POST["appointment_id"] ?? 0);
$amount         = floatval($_POST["amount"] ?? 0);
$payment_method = trim($_POST["payment_method"] ?? "");
$payment_status = trim($_POST["payment_status"] ?? "paid");
$transaction_id = trim($_POST["transaction_id"] ?? "");

if ($appointment_id <= 0 || $amount <= 0 || $payment_method === "" || $transaction_id === "") {
    echo json_encode(["status" => "error", "message" => "Invalid payment data"]);
    exit;
}

/* Validate payment method */
$allowed_methods = ["cash", "credit_card", "paypal"];
if (!in_array($payment_method, $allowed_methods)) {
    echo json_encode(["status" => "error", "message" => "Invalid payment method"]);
    exit;
}

/* Validate payment status */
$allowed_status = ["paid", "unpaid", "refunded"];
if (!in_array($payment_status, $allowed_status)) {
    echo json_encode(["status" => "error", "message" => "Invalid payment status"]);
    exit;
}

/* Check appointment exists */
$chk = $conn->prepare(
    "SELECT appointment_id FROM appointments WHERE appointment_id = ?"
);
$chk->bind_param("i", $appointment_id);
$chk->execute();
$chk->store_result();

if ($chk->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Appointment not found"]);
    exit;
}
$chk->close();

/* Block duplicate payments */
$dup = $conn->prepare(
    "SELECT payment_id FROM payments WHERE appointment_id = ?"
);
$dup->bind_param("i", $appointment_id);
$dup->execute();
$dup->store_result();

if ($dup->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Payment already exists for this appointment"
    ]);
    exit;
}
$dup->close();

/* Insert payment */
$stmt = $conn->prepare(
    "INSERT INTO payments
     (appointment_id, amount, payment_method, payment_status, transaction_id)
     VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "idsss",
    $appointment_id,
    $amount,
    $payment_method,
    $payment_status,
    $transaction_id
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Payment recorded successfully",
        "payment_id" => $stmt->insert_id
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Payment failed"
    ]);
}

$stmt->close();
$conn->close();
?>
