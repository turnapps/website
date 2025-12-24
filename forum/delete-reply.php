<?php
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
	$reply_id_to_delete = (int)$_POST["id"] ?? 0;
	if (empty($_POST["csrf_token"]) || !isset($_POST["csrf_token"]) || $_POST["csrf_token"] !== $_SESSION["csrf_token"]) {
		http_response_code(403);
		die("Request verification failed.");
	}
	$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
	$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
	$stmt->execute();
	$user_result = $stmt->fetch(PDO::FETCH_ASSOC);
	$userid = (int)$user_result["id"];
	$stmt = $pdo->prepare("SELECT * FROM forum_reply WHERE id = :id");
	$stmt->bindValue(":id", $reply_id_to_delete, PDO::PARAM_INT);
	$stmt->execute();
	$reply_data = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$reply_data) {
		die("Reply not found.");
	}
	$reply_user_id = (int)$reply_data["user_id"];
	if ($reply_data && $reply_user_id == $userid) {
		$topic_id = $reply_data["topic_id"];
		$stmt = $pdo->prepare("DELETE FROM forum_reply WHERE id = :id");
		$stmt->bindValue(":id", $reply_id_to_delete, PDO::PARAM_INT);
		$stmt->execute();
		$stmt = $pdo->prepare("UPDATE forum_topics SET replies_count = replies_count - 1 WHERE id = :id");
		$stmt->bindValue(":id", $topic_id, PDO::PARAM_INT);
		$stmt->execute();
		header("Location: /forum/topic.php?id=" . $topic_id);
		exit;
	} else {
		http_response_code(403);
		die("Sorry, you don't have permission to delete this reply.");
	}
} else {
	http_response_code(400);
	die("Request verification failed.");
}