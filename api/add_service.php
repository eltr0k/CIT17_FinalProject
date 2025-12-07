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

$service_name = trim($_POST["service_name"] ?? "");
$description  = trim($_POST["description"] ?? "");
$duration     = intval($_POST["duration"] ?? 0);
$price        = floatval($_POST["price"] ?? 0);

if ($service_name === "" || $duration <= 0 || $price < 0) {
    echo json_encode(["status" => "error", "message" => "Invalid service data"]);
    exit;
}

/* Insert new service */
$stmt = $conn->prepare(
    "INSERT INTO services (service_name, description, duration, price)
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param("ssid", $service_name, $description, $duration, $price);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Service added successfully",
        "service_id" => $stmt->insert_id
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to add service"]);
}

$stmt->close();
$conn->close();
?>
