<?php
$token = $_GET["key"] ?? "";
$error = "";
$success = false;

require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (empty($token)) {
	turnapps_die("Invalid link", "Invalid token.");
}

if ($_SESSION["PASSWORD_RESET_KEY"] !== $token || $_SESSION["PASSWORD_RESET_EXPIRES"] < time() || !isset($_SESSION["PASSWORD_RESET_EMAIL"]) || empty($_SESSION["PASSWORD_RESET_EMAIL"])) {
	turnapps_die("Invalid link", "This link is invalid or has expired.");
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
    turnapps_die("Internal Server Error", "An internal error occurred. please try later.<br>if problem continue, contact to TurnApps administrator.");
}

if (!isset($_SESSION["csrf_token"]) || empty($_SESSION["csrf_token"])) {
	$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$csrftoken = $_POST["csrf_token"] ?? "";
	if (!isset($csrftoken) || empty($csrftoken) || $csrftoken !== $_SESSION["csrf_token"]) {
		$error = "Request verification failed.";
	} else {
	$new_password = $_POST["password"];
	$confirm_password = $_POST["confirm_password"];
	if ($new_password === $confirm_password) {
		$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
		$stmt = $pdo->prepare("UPDATE users SET password = :password WHERE email = :email");
		$stmt->bindValue(":password", $hashed_password);
		$stmt->bindValue(":email", $_SESSION["PASSWORD_RESET_EMAIL"]);
		$stmt->execute();
		$success = true;
		unset($_SESSION["PASSWORD_RESET_EMAIL"]);
		unset($_SESSION["PASSWORD_RESET_EXPIRES"]);
		unset($_SESSION["PASSWORD_RESET_KEY"]);
	} else {
		$error = "Passwords do not match.";
	}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width">
		<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
		<title>Forgot password - TurnApps</title>
		<meta name="robots" content="noindex, nofollow">
	</head>
	<body>
		<div class="container">
			<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
			<div class="content">
				<h1>Forgot password</h1>
				<?php if ($success): ?>
					<div class="alert alert-success">Password updated! <a href="/user/login">Login here</a></div>
				<?php else: ?>
					<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
					<form method="POST">
						<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
						<div class="form-floating mb-3">
							<input type="password" id="passwordNew" name="password" class="form-control" required minlength="8">
							<label for="passwordNew">New Password</label>
						</div>
						<div class="form-floating mb-3">
							<input type="password" id="passwordNewConfirm" name="confirm_password" class="form-control" required minlength="8">
							<label for="passwordNewConfirm">Confirm New Password</label>
						</div>
						<button type="submit" class="btn btn-primary">Update Password</button>
					</form>
				<?php endif; ?>
			</div>
			<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
		</div>
	</body>
</html>