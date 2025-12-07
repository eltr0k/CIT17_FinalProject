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

$availability_id = intval($_POST["availability_id"] ?? 0);

if ($availability_id <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid availability ID"]);
    exit;
}

/* Safety check: block delete if linked to active appointments */
$check = $conn->prepare(
    "SELECT a.appointment_id
     FROM appointments a
     JOIN availability v 
       ON a.therapist_id = v.therapist_id
      AND a.appointment_date = v.date
     WHERE v.availability_id = ?
       AND a.status IN ('pending','confirmed')
     LIMIT 1"
);
$check->bind_param("i", $availability_id);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Cannot delete availability with active appointments"
    ]);
    exit;
}
$check->close();

/* Delete */
$del = $conn->prepare(
    "DELETE FROM availability WHERE availability_id = ?"
);
$del->bind_param("i", $availability_id);

if ($del->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Availability deleted successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete availability"
    ]);
}

$del->close();
$conn->close();
?>
