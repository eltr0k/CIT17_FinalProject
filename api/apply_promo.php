<?php
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$promo_code   = trim($_POST["promo_code"] ?? "");
$total_amount = floatval($_POST["total_amount"] ?? 0);

if ($promo_code === "" || $total_amount <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

/* Check promo */
$stmt = $conn->prepare(
    "SELECT discount_percent, start_date, end_date
     FROM promotions
     WHERE promo_code = ?"
);
$stmt->bind_param("s", $promo_code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Invalid promo code"]);
    exit;
}

$promo = $result->fetch_assoc();
$today = date("Y-m-d");

if ($today < $promo["start_date"] || $today > $promo["end_date"]) {
    echo json_encode(["status" => "error", "message" => "Promo code expired"]);
    exit;
}

$discount = ($promo["discount_percent"] / 100) * $total_amount;
$final_total = $total_amount - $discount;

echo json_encode([
    "status" => "success",
    "original_total" => $total_amount,
    "discount_percent" => $promo["discount_percent"],
    "discount_amount" => round($discount, 2),
    "final_total" => round($final_total, 2)
]);

$stmt->close();
$conn->close();
?>
