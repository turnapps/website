<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
$error_message = "";
$success_message = "";

$pdo = null;
if (!isset($_SESSION["csrf_token"]) || empty($_SESSION["csrf_token"])) {
	$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_GET["action"]) && $_GET["action"] === "submit") {
	$username = trim($_POST["username"] ?? "");
	$email = trim($_POST["email"] ?? "");
	$password = $_POST["password"] ?? "";
	$csrftoken = $_POST["csrf_token"] ?? "";
	if (!isset($csrftoken) || empty($csrftoken) || $_SESSION["csrf_token"] !== $csrftoken) {
		$error_message = "Request verification failed.";
	} else {
	$confirm_password = $_POST["confirm_password"] ?? "";
	if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
		$error_message = "All fields are required.";
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error_message = "Invalid email format.";
	} elseif (strlen($password) < 8) {
		$error_message = "Password must be at least 8 characters.";
	} elseif ($password !== $confirm_password) {
		$error_message = "Passwords do not match.";
	} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
		$error_message = "Username can only contain letters, numbers, and underscores.";
	} else {
		try {
			$dsn = "mysql:host=127.0.0.1;dbname=" . getenv("TURNAPPS_DB_NAME") . ";charset=utf8";
			$user = getenv("TURNAPPS_DB_USER");
			$pass = getenv("TURNAPPS_DB_PASSWORD");
			$pdo = new PDO($dsn, $user, $pass);
			$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u OR email = :e");
			$stmt->bindValue(":u", $username);
			$stmt->bindValue(":e", $email);
			$stmt->execute();
			if ($stmt->fetchColumn() > 0) {
				$error_message = "Username or Email already exists.";
			} else {
				$hashed_password = password_hash($password, PASSWORD_DEFAULT);
				$stmt = $pdo->prepare("INSERT INTO users (username, password, last_active, email_auth_enabled, created_at) VALUES (:u, :p, NOW(), :ea, NOW())");
				$stmt->bindValue(":u", $username);
				$stmt->bindValue(":p", $hashed_password);
				$stmt->bindValue(":ea", 0, PDO::PARAM_INT);
				$stmt->execute();
				$_SESSION["SIGNUP_EMAIL"] = $email;
				$_SESSION["signup_email_token"] = bin2hex(random_bytes(32));
				$_SESSION["signup_email_expires"] = time() + 86400;
				$_SESSION["SIGNUP_USER_NAME"] = $username;
				$signup_url = "https://turnapps.f5.si/user/verify-email?token=" . $_SESSION["signup_email_token"];
				$subject = "[TurnApps] Verify your email";
				$message = "Thanks for signing up!\nTo complete signup, Click this link: " . $signup_url . "\nNote: This email will expire in 1 day.\nTurnApps";
				$headers = "From: TurnApps <no-reply@turnapps.f5.si>";
				mb_send_mail($email, $subject, $message, $headers);
				$success_message = "Account created! please check your email to verify email. If email has not sent, there was an error.";
			}
		} catch (PDOException) {
			$error_message = "An internal error occurred. please try later.";
		}
	}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
        <title>Sign up - TurnApps</title>
	</head>
	<body>
		<div class="container">
			<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
			<div class="content">
				<h1>Sign up</h1>
				<?php if ($error_message): ?>
					<div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
				<?php endif; ?>
				<?php if ($success_message): ?>
					<div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
				<?php else: ?>
					<p><strong>All fields are required.</strong></p>
					<form action="?action=submit" method="POST">
						<div class="form-floating mb-3">
							<input type="text" class="form-control" name="username" id="username" placeholder="User name" required maxlength="20" pattern="^[a-zA-Z0-9_]+$">
							<label for="username">User name</label>
						</div>
						<div class="form-floating mb-3">
							<input type="email" class="form-control" autocomplete="email" name="email" id="email" placeholder="Email" required>
							<label for="email">Email</label>
						</div>
						<div class="form-floating mb-3">
							<input type="password" class="form-control" autocomplete="new-password" name="password" id="password" placeholder="Password" required minlength="8">
							<label for="password">Password</label>
						</div>
						<div class="form-floating mb-3">
							<input type="password" class="form-control" name="confirm_password" id="confirmPassword" placeholder="Confirm Password" required minlength="8">
							<label for="confirmPassword">Confirm Password</label>
						</div>
						<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
						<button type="submit" class="btn btn-primary">Sign up</button>
					</form>
					<p>Already have an account? <a href="/user/login">Login</a></p>
				<?php endif; ?>
			</div>
			<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
		</div>
	</body>
</html>