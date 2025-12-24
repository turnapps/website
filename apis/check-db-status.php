<?php
header("Content-Type: application/json; charset=utf-8");

$status = "unknown";
$pdo = null;
try {
$dsn = "mysql:host=127.0.0.1;dbname=" . getenv("TURNAPPS_DB_NAME") . ";charset=utf8";
$user = getenv("TURNAPPS_DB_USER");
$pass = getenv("TURNAPPS_DB_PASSWORD");
$pdo = new PDO($dsn, $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$status = "operational";
$message = "Database is operational.";
} catch (PDOException) {
    $status = "outage";
	$message = "TurnApps is down.";
}

$json = array(
	"status" => $status,
	"message" => $message,
	"timestamp" => time()
);

echo json_encode($json);
exit;