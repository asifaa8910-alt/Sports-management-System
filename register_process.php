<?php
declare(strict_types=1);
session_start();
require __DIR__ . "/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.php");
    exit;
}

$firstName = trim($_POST["first_name"] ?? "");
$lastName = trim($_POST["last_name"] ?? "");
$email = trim($_POST["email"] ?? "");
$regNo = trim($_POST["reg_no"] ?? "");
$sport = trim($_POST["sport"] ?? "");
$role = trim($_POST["role"] ?? "");
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirm_password"] ?? "";

if (
    $firstName === "" || $lastName === "" || $email === "" || $regNo === "" ||
    $sport === "" || $role === "" || $password === "" || $confirmPassword === ""
) {
    $_SESSION["flash_error"] = "Please fill all required fields.";
    header("Location: register.php");
    exit;
}

if ($role === "staff_coach") {
    $role = "coach";
}

if (!in_array($role, ["student", "coach"], true)) {
    $_SESSION["flash_error"] = "Please select a valid account type.";
    header("Location: register.php");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION["flash_error"] = "Please enter a valid email address.";
    header("Location: register.php");
    exit;
}

if ($password !== $confirmPassword) {
    $_SESSION["flash_error"] = "Password and confirm password do not match.";
    header("Location: register.php");
    exit;
}

if (strlen($password) < 8) {
    $_SESSION["flash_error"] = "Password must be at least 8 characters.";
    header("Location: register.php");
    exit;
}

$studentCheckSql = "SELECT id FROM students WHERE email = :email OR reg_no = :reg_no LIMIT 1";
$studentCheckStmt = $pdo->prepare($studentCheckSql);
$studentCheckStmt->execute([
    ":email" => $email,
    ":reg_no" => $regNo,
]);

$coachCheckSql = "SELECT id FROM coaches WHERE email = :email OR reg_no = :reg_no LIMIT 1";
$coachCheckStmt = $pdo->prepare($coachCheckSql);
$coachCheckStmt->execute([
    ":email" => $email,
    ":reg_no" => $regNo,
]);

if ($studentCheckStmt->fetch() || $coachCheckStmt->fetch()) {
    $_SESSION["flash_error"] = "Email or registration number already exists.";
    header("Location: register.php");
    exit;
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$targetTable = $role === "coach" ? "coaches" : "students";

$insertSql = "INSERT INTO {$targetTable} (first_name, last_name, email, reg_no, sport, password_hash)
              VALUES (:first_name, :last_name, :email, :reg_no, :sport, :password_hash)";
$insertStmt = $pdo->prepare($insertSql);
$insertStmt->execute([
    ":first_name" => $firstName,
    ":last_name" => $lastName,
    ":email" => $email,
    ":reg_no" => $regNo,
    ":sport" => $sport,
    ":password_hash" => $passwordHash,
]);

$_SESSION["flash_success"] = "Registration successful. Please login now.";
header("Location: login.php");
exit;
