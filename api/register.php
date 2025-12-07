<?php
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

$full_name     = trim($_POST["full_name"] ?? "");
$email         = trim($_POST["email"] ?? "");
$phone_number  = trim($_POST["phone_number"] ?? "");
$password      = $_POST["password"] ?? "";
$role          = $_POST["role"] ?? "customer";

/* Basic validation */
if ($full_name === "" || $email === "" || $password === "") {
    echo json_encode(["status" => "error", "message" => "Required fields missing"]);
    exit;
}

/* Enforce valid role */
$allowed_roles = ["customer", "therapist", "admin"];
if (!in_array($role, $allowed_roles)) {
    echo json_encode(["status" => "error", "message" => "Invalid user role"]);
    exit;
}

/* Check if email already exists */
$check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["status" => "error", "message" => "Email already registered"]);
    exit;
}
$check->close();

/* Hash password */
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

/* Insert user */
$stmt = $conn->prepare(
    "INSERT INTO users (full_name, email, phone_number, password, role)
     VALUES (?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "sssss",
    $full_name,
    $email,
    $phone_number,
    $hashed_password,
    $role
);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "User registered successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Registration failed"]);
}

$stmt->close();
$conn->close();
?>
