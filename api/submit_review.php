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

$user_id        = $_SESSION["user_id"];
$appointment_id = intval($_POST["appointment_id"] ?? 0);
$rating         = intval($_POST["rating"] ?? 0);
$comment        = trim($_POST["comment"] ?? "");

if ($appointment_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

/* Verify appointment ownership and status */
$check = $conn->prepare(
    "SELECT status FROM appointments
     WHERE appointment_id = ? AND user_id = ?"
);
$check->bind_param("ii", $appointment_id, $user_id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Appointment not found"]);
    exit;
}

$row = $res->fetch_assoc();
if ($row["status"] !== "completed") {
    echo json_encode([
        "status" => "error",
        "message" => "Only completed appointments can be reviewed"
    ]);
    exit;
}
$check->close();

/* Prevent duplicate reviews */
$dup = $conn->prepare(
    "SELECT review_id FROM reviews WHERE appointment_id = ?"
);
$dup->bind_param("i", $appointment_id);
$dup->execute();
$dup->store_result();

if ($dup->num_rows > 0) {
    echo json_encode([
        "status" => "error",
        "message" => "This appointment already has a review"
    ]);
    exit;
}
$dup->close();

/* Insert review */
$stmt = $conn->prepare(
    "INSERT INTO reviews (appointment_id, user_id, rating, comment)
     VALUES (?, ?, ?, ?)"
);
$stmt->bind_param("iiis", $appointment_id, $user_id, $rating, $comment);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Review submitted successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to submit review"
    ]);
}

$stmt->close();
$conn->close();
?>
