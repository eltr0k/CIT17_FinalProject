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

$service_id = intval($_POST["service_id"] ?? 0);

if ($service_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid service ID"]);
    exit;
}

/* Check if service exists */
$check = $conn->prepare(
    "SELECT service_id FROM services WHERE service_id = ?"
);
$check->bind_param("i", $service_id);
$check->execute();
$check->store_result();

if ($check->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Service not found"]);
    exit;
}
$check->close();

/* Block delete if service is used in appointments */
$usage = $conn->prepare(
    "SELECT appointment_id FROM appointments WHERE service_id = ? LIMIT 1"
);
$usage->bind_param("i", $service_id);
$usage->execute();
$usage->store_result();

if ($usage->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Cannot delete service. It is already used in appointments."
    ]);
    exit;
}
$usage->close();

/* Safe delete */
$delete = $conn->prepare(
    "DELETE FROM services WHERE service_id = ?"
);
$delete->bind_param("i", $service_id);

if ($delete->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Service deleted successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Service deletion failed"
    ]);
}

$delete->close();
$conn->close();
?>
