<?php
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}

if (!isset($_SESSION["TURNAPPS_LOGGED_IN"]) || $_SESSION["TURNAPPS_LOGGED_IN"] !== true || !isset($_SESSION["TURNAPPS_USER_NAME"])) {
	http_response_code(401);
	die("Sorry, you don't have permission to edit this topic.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
	http_response_code(405);
	die("Invalid request.");
}

$pdo = null;
try {
$dsn = "mysql:host=127.0.0.1;dbname=" . getenv("TURNAPPS_DB_NAME") . ";charset=utf8";
$user = getenv("TURNAPPS_DB_USER");
$pass = getenv("TURNAPPS_DB_PASSWORD");
$pdo = new PDO($dsn, $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException) {
    die("An internal error occurred. please try later.");
}

if (empty($_POST["csrf_token"]) || !isset($_POST["csrf_token"]) || $_POST["csrf_token"] !== $_SESSION["csrf_token"]) {
	http_response_code(403);
	die("Request verification has failed.");
}

$topic_id = (int)$_POST["id"];
$new_title = $_POST["title"];
$new_content = $_POST["content"];

require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/lib/htmlpurifier/HTMLPurifier.auto.php");
$config = HTMLPurifier_Config::createDefault();
$purifier = new HTMLPurifier($config);

$stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
$stmt->execute();
$current_user_id = $stmt->fetchColumn();

if (!$current_user_id) {
	http_response_code(401);
	die("User could not be retrieved.");
}

$stmt = $pdo->prepare("SELECT user_id, category_id FROM forum_topics WHERE id = :topic_id");
$stmt->bindValue(":topic_id", $topic_id, PDO::PARAM_INT);
$stmt->execute();
$topic_data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$topic_data) {
	http_response_code(404);
	die("Topic not found.");
}

if ($topic_data["user_id"] != $current_user_id) {
	http_response_code(401);
	die("Sorry, you don't have permission to edit this topic.");
}

$category_id = $topic_data["category_id"];
$safe_title = htmlspecialchars($new_title);
$safe_content = $purifier->purify($new_content);

$stmt = $pdo->prepare("UPDATE forum_topics SET title = :title, content = :content, last_post_at = NOW() WHERE id = :topic_id");
$stmt->bindValue(":title", $safe_title);
$stmt->bindValue(":content", $safe_content);
$stmt->bindValue(":topic_id", $topic_id, PDO::PARAM_INT);
$stmt->execute();

header("Location: /forum/category.php?id=" . $category_id);
exit;