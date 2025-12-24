<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");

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

$verification_success = false;
$message = array(
    "type" => "",
    "text" => ""
);
if (isset($_GET["token"]) && !empty($_GET["token"])) {
    $token = $_GET["token"];
    $is_update_email = isset($_GET["update_email"]) && $_GET["update_email"] == 1;
    $session_token = $is_update_email ? ($_SESSION["verify_email_token"] ?? "") : ($_SESSION["signup_email_token"] ?? "");
    $expiry_time = $is_update_email ? ($_SESSION["verify_email_expires"] ?? 0) : ($_SESSION["signup_email_expires"] ?? 0);
    $username_to_verify = $is_update_email ? ($_SESSION["TURNAPPS_USER_NAME"] ?? "") : ($_SESSION["SIGNUP_USER_NAME"] ?? "");
    if ($token === $session_token && time() < $expiry_time && $username_to_verify !== null && !empty($username_to_verify)) {
        try {
            if ($is_update_email) {
                $new_email = $_SESSION["new_email_to_verify"];
                if ($new_email === null) {
                    $message["text"] = "New email is not found.";
                    $message["type"] = "danger";
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET email = :email WHERE username = :username");
                    $stmt->bindValue(":email", $new_email);
                    $stmt->bindValue(":username", $username_to_verify);
                    $stmt->execute();
                    $message["text"] = "Successfully updated your email address.";
                    $message["type"] = "success";
                    $verification_success = "true";
                }
            } else {
                $stmt = $pdo->prepare("UPDATE users SET email = :email WHERE username = :username");
                $stmt->bindValue(":email", $_SESSION["SIGNUP_EMAIL"]);
                $stmt->bindValue(":username", $username_to_verify);
                $stmt->execute();
                if ($stmt->rowCount() > 0) {
                    $message["text"] = "Thanks for signing up! your account is now enabled.";
                    $message["type"] = "success";
                    $verification_success = true;
                } else {
                    $message["text"] = "This email address may already verifyed, or verification URL is invalid.";
                    $message["type"] = "danger";
                }
            }
        } catch (PDOException) {
            http_response_code(500);
            $message["text"] = "Failed to process email verification.";
            $message["type"] = "danger";
        }
    } else {
        http_response_code(403);
        $message["text"] = "Request verification failed.";
        $message["type"] = "danger";
    }
    if ($verification_success) {
        if (isset($_SESSION["verify_email_token"])) unset($_SESSION["verify_email_token"]);
        if (isset($_SESSION["verify_email_expires"])) unset($_SESSION["verify_email_expires"]);
        if (isset($_SESSION["new_email_to_verify"])) unset($_SESSION["new_email_to_verify"]);
        if (isset($_SESSION["signup_email_token"])) unset($_SESSION["signup_email_token"]);
        if (isset($_SESSION["signup_email_expires"])) unset($_SESSION["signup_email_expires"]);
        if (isset($_SESSION["SIGNUP_USER_NAME"])) unset($_SESSION["SIGNUP_USER_NAME"]);
    }
}  else {
    http_response_code(403);
    $message["text"] = "Request verification failed.";
    $message["type"] = "danger";
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/head.html"); ?>
        <title>Verify your email - TurnApps</title>
        <meta name="robots" content="noindex, nofollow">
    </head>
    <body>
        <div class="container">
            <div class="m-2"><ol class="breadcrumb-list breadcrumb"></ol></div>
            <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/header.html"); ?>
            <div class="content">
                <h1>Verify your email</h1>
                <div class="alert alert-<?php echo $message["type"]; ?>" role="alert">
					<p><?php echo htmlspecialchars($message['text']); ?></p>
					<?php if (!isset($_GET["update_email"]) || $_GET["update_email"] !== 1): ?>
						<a href="/user/login" class="btn btn-primary">Login</a>
					<?php endif; ?>
				</div>
                <p>
                    <a class="btn btn-primary" href="/user/my-profile.php">Back to my profile</a>
                    <a clas="btn btn-secondary" href="/">Back to home page</a>
                </p>
            </div>
            <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>