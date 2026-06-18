<?php
declare(strict_types=1);
session_start();

$_SESSION = [];
session_destroy();

session_start();
$_SESSION["flash_success"] = "You have been logged out.";

header("Location: index.php");
exit;
