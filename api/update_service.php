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

$service_id   = intval($_POST["service_id"] ?? 0);
$service_name = trim($_POST["service_name"] ?? "");
$description  = trim($_POST["description"] ?? "");
$duration     = intval($_POST["duration"] ?? 0);
$price        = floatval($_POST["price"] ?? 0);

if ($service_id <= 0 || $service_name === "" || $duration <= 0 || $price < 0) {
    echo json_encode(["status" => "error", "message" => "Invalid update data"]);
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

/* Perform update */
$stmt = $conn->prepare(
    "UPDATE services
     SET service_name = ?, description = ?, duration = ?, price = ?
     WHERE service_id = ?"
);

$stmt->bind_param(
    "ssidi",
    $service_name,
    $description,
    $duration,
    $price,
    $service_id
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Service updated successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Service update failed"
    ]);
}

$stmt->close();
$conn->close();
?>
