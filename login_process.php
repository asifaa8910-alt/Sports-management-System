<?php
declare(strict_types=1);
session_start();
require __DIR__ . "/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$role = trim($_POST["role"] ?? "");

if ($email === "" || $password === "" || $role === "") {
    $_SESSION["flash_error"] = "Email, password and login type are required.";
    header("Location: login.php");
    exit;
}

if ($role === "staff_coach") {
    $role = "coach";
}

if (!in_array($role, ["student", "coach", "admin"], true)) {
    $_SESSION["flash_error"] = "Invalid login type selected.";
    header("Location: login.php");
    exit;
}

if ($role === "admin") {
    $sql = "SELECT id, name AS first_name, '' AS last_name, email, password_hash FROM admins WHERE email = :email LIMIT 1";
} else {
    $targetTable = $role === "coach" ? "coaches" : "students";
    $sql = "SELECT id, first_name, last_name, email, password_hash FROM {$targetTable} WHERE email = :email LIMIT 1";
}
$stmt = $pdo->prepare($sql);
$stmt->execute([":email" => $email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user["password_hash"])) {
    $_SESSION["flash_error"] = "Invalid email or password.";
    header("Location: login.php");
    exit;
}

$_SESSION["user_id"] = (int) $user["id"];
$_SESSION["first_name"] = $user["first_name"];
$_SESSION["last_name"] = $user["last_name"];
$_SESSION["email"] = $user["email"];
$_SESSION["role"] = $role;
$_SESSION["flash_success"] = "Login successful. Welcome back!";

if ($role === "student") {
    header("Location: student_dashboard.php");
    exit;
} elseif ($role === "admin") {
    header("Location: admin_dashboard.php");
    exit;
}

header("Location: coach_dashboard.php");
exit;
