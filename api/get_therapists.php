<?php
require_once "../config/db.php";

$result = $conn->query(
    "SELECT user_id, full_name 
     FROM users 
     WHERE role = 'therapist'
     ORDER BY full_name ASC"
);

$therapists = [];

while ($row = $result->fetch_assoc()) {
    $therapists[] = $row;
}

echo json_encode([
    "status" => "success",
    "therapists" => $therapists
]);

$conn->close();
?>
