<?php
declare(strict_types=1);
session_start();
require __DIR__ . "/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "student") {
    $_SESSION["flash_error"] = "Please login as student first.";
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: student_dashboard.php");
    exit;
}

$studentId = (int) $_SESSION["user_id"];
$eventId = (int) ($_POST["event_id"] ?? 0);

if ($eventId <= 0) {
    $_SESSION["flash_error"] = "Invalid event selected.";
    header("Location: student_dashboard.php");
    exit;
}

$eventCheckSql = "SELECT id FROM events WHERE id = :id AND event_date >= CURDATE() LIMIT 1";
$eventCheckStmt = $pdo->prepare($eventCheckSql);
$eventCheckStmt->execute([":id" => $eventId]);
$eventExists = $eventCheckStmt->fetch();

if (!$eventExists) {
    $_SESSION["flash_error"] = "Event not found or not open for registration.";
    header("Location: student_dashboard.php");
    exit;
}

try {
    $insertSql = "INSERT INTO student_event_registrations (student_id, event_id) VALUES (:student_id, :event_id)";
    $insertStmt = $pdo->prepare($insertSql);
    $insertStmt->execute([
        ":student_id" => $studentId,
        ":event_id" => $eventId,
    ]);
    $_SESSION["flash_success"] = "Event registration successful.";
} catch (PDOException $e) {
    if ($e->getCode() === "23000") {
        $_SESSION["flash_error"] = "You are already registered for this event.";
    } else {
        $_SESSION["flash_error"] = "Could not register right now. Try again.";
    }
}

header("Location: student_dashboard.php");
exit;
