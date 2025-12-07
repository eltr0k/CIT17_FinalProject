<?php
require_once "../config/db.php";

$result = $conn->query(
    "SELECT service_id, service_name, description, duration, price
     FROM services
     ORDER BY service_name ASC"
);

$services = [];

while ($row = $result->fetch_assoc()) {
    $services[] = $row;
}

echo json_encode([
    "status" => "success",
    "services" => $services
]);

$conn->close();
?>
