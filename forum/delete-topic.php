<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
$is_logged_in = isset($_SESSION['TURNAPPS_LOGGED_IN']) && $_SESSION["TURNAPPS_LOGGED_IN"];
if ($_SERVER["REQUEST_METHOD"] === "POST" && $is_logged_in && isset($_POST["id"]) && is_numeric($_POST["id"])) {
	$topic_id_to_delete = (int)$_POST["id"] ?? 0;
	if (empty($_POST["csrf_token"]) || !isset($_POST["csrf_token"]) || $_POST["csrf_token"] !== $_SESSION["csrf_token"]) {
		http_response_code(403);
		die("Request verification failed.");
	}
	$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
	$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
	$stmt->execute();
	$user_result = $stmt->fetch(PDO::FETCH_ASSOC);
	$userid = (int)$user_result["id"];
	$stmt = $pdo->prepare("SELECT * FROM forum_topics WHERE id = :id");
	$stmt->bindValue(":id", $topic_id_to_delete, PDO::PARAM_INT);
	$stmt->execute();
	$topic_data = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$topic_data) {
		http_response_code(404);
		die("Topic not found.");
	}
	$topic_user_id = (int)$topic_data["user_id"];
	if ($topic_data && $topic_user_id == $userid) {
		$category_id = $topic_data["category_id"];
		$stmt = $pdo->prepare("DELETE FROM forum_reply WHERE topic_id = :topic_id");
		$stmt->bindValue(":topic_id", $topic_id_to_delete, PDO::PARAM_INT);
		$stmt->execute();
		$stmt = $pdo->prepare("DELETE FROM forum_topics WHERE id = :id");
		$stmt->bindValue(":id", $topic_id_to_delete, PDO::PARAM_INT);
		$stmt->execute();
		header("Location: /forum/category.php?id=" . $category_id);
		exit;
	} else {
		http_response_code(403);
		die("Sorry, you don't have permission to delete this topic.");
	}
} else {
	http_response_code(400);
	die("Request verification failed.");
}