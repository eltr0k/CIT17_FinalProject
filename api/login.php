<?php
session_start();
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
    exit;
}

$email    = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    echo json_encode(["status" => "error", "message" => "Email and password required"]);
    exit;
}

/* Fetch user by email */
$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, password, role 
     FROM users 
     WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Invalid credentials"]);
    exit;
}

$user = $result->fetch_assoc();

/* Verify hashed password */
if (!password_verify($password, $user["password"])) {
    echo json_encode(["status" => "error", "message" => "Invalid credentials"]);
    exit;
}

/* Start session */
$_SESSION["user_id"]   = $user["user_id"];
$_SESSION["full_name"] = $user["full_name"];
$_SESSION["role"]      = $user["role"];
$_SESSION["email"]     = $user["email"];

echo json_encode([
    "status" => "success",
    "message" => "Login successful",
    "user" => [
        "user_id" => $user["user_id"],
        "full_name" => $user["full_name"],
        "role" => $user["role"]
    ]
]);

$stmt->close();
$conn->close();
?>
