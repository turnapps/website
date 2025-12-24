<?php
/**
 * TurnApps User Info API
 * Checks login status, and returns user information as JSON.
 * If not logged in, it returns null.
 */
header("Content-Type: application/json; charset=utf-8");
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!isset($_SESSION["TURNAPPS_LOGGED_IN"]) || $_SESSION["TURNAPPS_LOGGED_IN"] == false) {
	echo json_encode(null);
	exit;
}

$pdo = null;
try {
    $dsn = "mysql:host=127.0.0.1;dbname=" . getenv("TURNAPPS_DB_NAME") . ";charset=utf8";
    $user = getenv("TURNAPPS_DB_USER");
    $pass = getenv("TURNAPPS_DB_PASSWORD");
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException) {
    http_response_code(500);
    echo "Internal Server Error";
	exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
$stmt->execute();
$turnapps_account = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$turnapps_account) {
	echo json_encode(null);
	exit;
}

$json = array(
	"id" => (int)$turnapps_account["id"],
	"name" => $turnapps_account["username"],
	"display_name" => $turnapps_account["display_name"] != null && !empty($turnapps_account["display_name"]) ? $turnapps_account["display_name"] : $turnapps_account["username"],
	"avatar" => $turnapps_account["avatar"] != null && !empty($turnapps_account["avatar"]) ? $turnapps_account["avatar"] : "/contents/images/no-profile-picture.jpg",
	"role" => $turnapps_account["role"] != null && !empty($turnapps_account["role"]) ? $turnapps_account["role"] : "user"
);
echo json_encode($json);
exit;