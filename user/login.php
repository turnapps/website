<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
define("TURNAPPS_LOGIN_MAX_ATTEMPTS", 5);
define("TURNAPPS_LOGIN_LOCKOUT_TIME", 300);
$error_message = "";
$show_2fa_form = false;
$current_ip_address = $_SERVER['REMOTE_ADDR'];
if (!isset($_SESSION['login_attempts'][$current_ip_address])) {
    $_SESSION['login_attempts'][$current_ip_address] = array(
        'count' => 0,
        'lock_until' => 0
    );
}

if (!isset($_SESSION["csrf_token"]) || empty($_SESSION["csrf_token"])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_GET["action"]) && $_GET["action"] === "verify_2fa") {
	if (isset($_SESSION["2FA_PENDING_USER"]) && $_POST["2fa_code"] === $_SESSION["2FA_CODE"]) {
		$csrftoken = $_POST["csrf_token"] ?? "";
		if (empty($csrftoken) || !isset($csrftoken) || $csrftoken !== $_SESSION["csrf_token"]) {
			$error_message = "Request verification failed.";
		} else {
		if (time() < $_SESSION["2FA_EXPIRES"]) {
			session_regenerate_id(true);
			$_SESSION["TURNAPPS_LOGGED_IN"] = true;
			$_SESSION["TURNAPPS_USER_NAME"] = $_SESSION["2FA_PENDING_USER"]["username"];
			
			unset($_SESSION["2FA_PENDING_USER"]);
			unset($_SESSION["2FA_CODE"]);
			unset($_SESSION["2FA_EXPIRES"]);
			session_regenerate_id();
			header("Location: /");
			exit;
		} else {
			$error_message = "2FA code has expired. Please login again.";
		}
		}
	} else {
		$error_message = "Invalid 2FA code.";
		$show_2fa_form = true;
	}
}

$attempt_info = &$_SESSION['login_attempts'][$current_ip_address];
if ($_SERVER['REQUEST_METHOD'] === "POST") {
    if (isset($_GET['action']) && $_GET['action'] === "submit") {
        if (time() < $attempt_info["lock_until"]) {
            $remaining_time = $attempt_info["lock_until"] - time();
            $error_message = "You're locked out because too many bad login attempts. Remaining: " . ceil($remaining_time / 60) . ".";
        } else {
			$csrftoken = $_POST["csrf_token"] ?? "";
			if (empty($csrftoken) || !isset($csrftoken) || $csrftoken !== $_SESSION["csrf_token"]) {
				$error_message = "Request verification failed.";
			} else {
            if ($attempt_info["count"] >= TURNAPPS_LOGIN_MAX_ATTEMPTS) {
                $attempt_info["count"] = 0;
                $attempt_info["lock_until"] = 0;
            }
            try {
             $username = $_POST['username'];
             $password = $_POST['password'];
             $dsn = "mysql:host=127.0.0.1;dbname=" . getenv("TURNAPPS_DB_NAME") . ";charset=utf8";
             $user = getenv("TURNAPPS_DB_USER");
             $pass = getenv("TURNAPPS_DB_PASSWORD");
             $pdo = new PDO($dsn, $user, $pass);
             $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
             $stmt = $pdo->prepare("select * from users where username = :username");
             $stmt->bindValue(":username", $username);
             $stmt->execute();
             $u = $stmt->fetch(PDO::FETCH_ASSOC);
             if ($u['username'] === $username && password_verify($password, $u['password'])) {
				if (!isset($u["email"]) || empty($u["email"])) {
					$error_message = "The email of this user isn't verified.";
				} else {
				 if (isset($u["email_auth_enabled"]) && $u["email_auth_enabled"] == 1) {
					 $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
					 $_SESSION["2FA_PENDING_USER"] = $u;
					 $_SESSION["2FA_CODE"] = $code;
					 $_SESSION["2FA_EXPIRES"] = time() + 600;
					 mb_internal_encoding("UTF-8");
					 $subject = "[TurnApps] Your Login Verification Code";
					 $message = "Your verification code is: " . $code . "\nThis code expires in 10 minutes.";
					 $headers = "From: TurnApps <no-reply@turnapps.f5.si>";
					 mb_send_mail($u["email"], $subject, $message, $headers);
					 $show_2fa_form = true;
				 } else {
				 session_regenerate_id(true);
				 if (isset($_POST["remember_me"])) {
					 session_set_cookie_params(604800);
				 }
             	 $_SESSION['TURNAPPS_LOGGED_IN'] = true;
                 $_SESSION['TURNAPPS_USER_NAME'] = $username;
				 $redirect_url = "/";
				 if (isset($_POST['redirect']) && !empty($_POST['redirect'])) {
					 $user_input_path = urldecode($_POST['redirect']);
					 if (preg_match('/^\/[a-zA-Z0-9_\-.\/=?&]*$/', $user_input_path)) {
						 $redirect_url = $user_input_path;
					 }
				 }
                 header("Location: " . $redirect_url);
                 exit;
				 }
				}
             } else {
             	$error_message = "The user name or password is incorrect.";
                 $attempt_info['count']++;
                 if ($attempt_info['count'] >= TURNAPPS_LOGIN_MAX_ATTEMPTS) {
                 	$attempt_info['lock_until'] = time() + TURNAPPS_LOGIN_LOCKOUT_TIME;
                     $error_message = "You're locked out because too many bad login attempts.";
                 }
             }
            } catch (PDOException $e) {
            	$error_message = "An internal error occrred. Please try later.";
            }
			}
        }
    }
}
if (isset($_GET['action']) && $_GET['action'] === "logout") {
    $_SESSION = array();
    session_destroy();
    session_regenerate_id();
    header("Location: /user/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_GET["action"]) && $_GET["action"] === "send_password_reset") {
	$csrftoken = $_POST["csrf_token"] ?? "";
	if (empty($csrftoken) || !isset($csrftoken) || $csrftoken !== $_SESSION["csrf_token"]) {
		$error_message = "Request verification failed.";
	} else {
	$email = $_POST["email"];
	$_SESSION["PASSWORD_RESET_EMAIL"] = $email;
	$_SESSION["PASSWORD_RESET_KEY"] = bin2hex(random_bytes(32));
	$_SESSION["PASSWORD_RESET_EXPIRES"] = time() + 3600;
	$reset_url = "https://turnapps.f5.si/user/password-reset?key=" . $_SESSION["PASSWORD_RESET_KEY"];
	mb_internal_encoding("UTF-8");
	$subject = "[TurnApps]Password reset requested";
	$message = "Hi!\nNew password reset is requested:\nClick this link to reset password: " . $reset_url . "\nIf this password reset is mistake, you account may have been hacked. please ignore and delete this email.\nNote: This link will expire in 1 hour.\nTurnApps";
	$headers = "From: TurnApps <no-reply@turnapps.f5.si>";
	mb_send_mail($email, $subject, $message, $headers);
	}
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
        <title>Login - TurnApps</title>
        <meta name="robots" content="noindex, nofollow">
    </head>
    <body>
        <div class="container">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
            <div class="content">
                <div class="m-2"><ol class="breadcrumb-list breadcrumb"></ol></div>
                <h1>Login</h1>
                <?php if (isset($error_message) && !empty($error_message)): ?>
                 <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>
				<?php if ($show_2fa_form): ?>
					<div class="card p-4 shadow-sm">
						<p>A verification code has been sent to your email. Please enter it below.</p>
						<form action="?action=verify_2fa" method="POST">
							<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
							<div class="form-floating mb-3">
								<input type="text" class="form-control" name="2fa_code" id="2fa_code" placeholder="6-digits code" required maxlength="6">
								<label for="2fa_code">Verification Code</label>
							</div>
							<button type="submit" class="btn btn-primary w-100">Login</button>
						</form>
					</div>
				<?php else: ?>
                <form action="?action=submit" method="post">
					<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" autocomplete="username" placeholder="User name" name="username" id="username" required>
                        <label for="username">User name</label>
                    </div>
                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" autocomplete="current-password" placeholder="Password" name="password" id="password" required>
                        <label for="password">Password</label>
                    </div>
					<div class="remember-me form-check">
						<input type="checkbox" id="rememberMe" class="form-check-input" name="remember_me">
						<label for="rememberMe" class="form-check-label">Remember me</label>
					</div>
					<div class="dummy-checkox form-check">
						<input type="checkbox" id="dummyCheck" class="form-check-input" name="dummy">
						<label for="dummyCheck" class="form-check-label">RealRosa is the best</label>
					</div>					
                    <button type="submit" class="btn btn-primary">Login</button>
					<input type="hidden" name="redirect" value="<?php echo isset($_GET['redirect']) && !empty($_GET['redirect']) && preg_match('/^\/[a-zA-Z0-9_\-.\/=?&]*$/', urldecode($_GET['redirect'])) ? urlencode(htmlspecialchars(trim($_GET['redirect']))) : urlencode("/"); ?>">
                </form>
				<?php endif; ?>
				<a data-bs-toggle="modal" href="#" data-bs-target="#forgotPassword">Forgot password?</a>
				<p>Don't have an account? <a href="/user/signup.php">Sign up</a></p>
				<form method="POST" action="?action=send_password_reset">
				<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
				<div class="modal fade" id="forgotPassword" tabindex="-1" aria-labelledby="forgotPasswordLabel" aria-hidden="true">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<h1 class="modal-title fs-5" id="forgotPasswordLabel">Forgot password</h1>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body">
								<p>When click "Submit" button, we send email for verification.</p>
								<div class="form-floating mb-3">
									<input type="email" autocomplete="email" id="emailPasswordReset" name="email" class="form-control" placeholder="Email">
									<label for="emailPasswordReset">Email</label>
								</div>
							</div>
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
								<button type="submit" class="btn btn-primary">Submit</button>
							</div>
						</div>
					</div>
				</div>
				</form>
            </div>
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>