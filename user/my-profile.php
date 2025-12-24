<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
$logged_in = isset($_SESSION["TURNAPPS_LOGGED_IN"]) && $_SESSION["TURNAPPS_LOGGED_IN"] ? true : false;
$username = isset($_SESSION["TURNAPPS_USER_NAME"]) ? $_SESSION["TURNAPPS_USER_NAME"] : "";
$sql_result = null;
if (!$logged_in || empty($username)) {
	$redirect_to = urlencode("/user/my-profile.php?tab=info");
    header("Location: /user/login?redirect=" . $redirect_to);
    exit;
}
if (!isset($_GET['tab'])) {
    header("Location: /user/my-profile?tab=info");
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
    turnapps_die("Internal Server Error", "An internal error occurred. please try later.<br>if problem continue, contact to TurnApps administrator.");
}
if (isset($_GET['tab']) && $_GET['tab'] === "info") {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->bindValue(":username", $username);
    $stmt->execute();
    $sql_result = $stmt->fetch(PDO::FETCH_ASSOC);
}
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
$stmt->bindValue(":username", $username);
$stmt->execute();
$sql_result = $stmt->fetch(PDO::FETCH_ASSOC);
if (isset($_GET['tab']) && $_GET['tab'] == "edit" && $_SERVER['REQUEST_METHOD'] == "POST" && $_GET['submit'] == "true") {
    $message = array(
        "text" => "",
        "type" => "error"
    );
    $csrf_token = $_POST["csrf_token"] ?? "";
    if (empty($csrf_token) || $csrf_token !== $_SESSION["csrf_token"]) {
        $message["text"] = "Request verification failed.";
    } else {
    $display_name = $_POST['display_name'] ?? "";
    $avatar = $_POST['avatar'] ?? "";
    $display_name = htmlspecialchars(trim($display_name));
    if (!empty($display_name)) {
        $stmt = $pdo->prepare("UPDATE users SET display_name = :name WHERE username = :username");
        $stmt->bindValue(":name", $display_name);
        $stmt->bindValue(":username", $username);
        $stmt->execute();
    }
    $avatar_path = null;
    $use_gravatar = false;
    if ($avatar === "upload" && isset($_FILES["avatarUpload"]) && $_FILES['avatarUpload']["error"] === UPLOAD_ERR_OK) {
        $allowed_extension = array("jpg", "jpeg", "png", "webp", "gif");
        $file = $_FILES['avatarUpload'];
        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . "/contents/avatars/";
        $extension = pathinfo($file["name"], PATHINFO_EXTENSION);
        if (!in_array(strtolower($extension), $allowed_extension)) {
            $message["text"] = "Invalid file type. Only JPEG, PNG, WEBP, GIF are allowed.";
        }
        if (@getimagesize($file["tmp_name"]) === false) {
            $message["text"] = "The uploaded image is not valid.";
        }
        $new_filename = uniqid() . "." . $extension;
        $destination = $upload_dir . $new_filename;
        if (empty($message["text"])) {
            if (move_uploaded_file($file["tmp_name"], $destination)) {
                $avatar_path = "/contents/avatars/" . $new_filename;
            } else {
                // Failed to upload avatar
                $message["text"] = "Failed to upload avatar. please try later.";
            }
        }
    } elseif ($avatar === "gravatar") {
        $use_gravatar = true;
        try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->bindValue(":username", $username);
        $stmt->execute();
        $user_email = $stmt->fetch(PDO::FETCH_ASSOC);
        $avatar_path = "https://www.gravatar.com/avatar/" . md5(strtolower(trim($user_email["email"]))) . "?s=150";
        } catch (PDOException) {
            $message["text"] = "An internal error has occurred. please try later.";
        }
    } elseif ($avatar === "no") {
        $avatar_path = "";
    }
    if (empty($message["text"]) && ($avatar_path !== null || $use_gravatar)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET avatar = :avatar WHERE username = :username");
            $stmt->bindValue(":avatar", $avatar_path);
            $stmt->bindValue(":username", $username);
            $stmt->execute();
        } catch (PDOException) {
            $message["text"] = "An internal error has occurred. please try later.";
        }
    }
    if (isset($_POST["description"])) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET description = :bio WHERE username = :username");
            $stmt->bindValue(":bio", htmlspecialchars(trim($_POST["description"])));
            $stmt->bindValue(":username", $username);
            $stmt->execute();
        } catch (PDOException) {
            $message["text"] = "An internal error has occurred. please try later.";
        }
    }
    if (isset($_POST["email"]) && !empty($_POST["email"]) && $_POST["email"] !== $sql_result["email"]) {
        if (filter_var($_POST["email"], FILTER_VALIDATE_EMAIL)) {
            $_SESSION["new_email_to_verify"] = $_POST["email"];
            $_SESSION["verify_email_token"] = bin2hex(random_bytes(32));
            $email_verification_url = "https://turnapps.f5.si/user/verify-email.php?token=" . $_SESSION["verify_email_token"] . "&update_email=1";
            $email_expires_in = time() + 86400;
            $_SESSION["verify_email_expires"] = $email_expires_in;
            $subject = "[TurnApps]Important: Your email address has changed";
            $mail_content = "Hi!\n";
            $mail_content .= "This email was surely sent because of an important notice.\n";
            $mail_content .= "Your email address has changed!\n";
            $mail_content .= "Old: " . $sql_result["email"] . "\n";
            $mail_content .= "New: " . $_POST["email"] . "\n";
            $mail_content .= "Click this link to verify email: " . $email_verification_url . "\n";
            $mail_content .= "If this is mistake, your account may have been hacked. please contact to site administrator.\n";
            $mail_content .= "Note: this email will expire in 1 day. if this email has expired, please request a new email.\n";
            $mail_content .= "TurnApps";
            $headers = "From: TurnApps<no-reply@turnapps.f5.si>\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            mb_internal_encoding("UTF-8");
            if (!mb_send_mail($sql_result["email"], $subject, $mail_content, $headers)) {
                $message["text"] = "Failed to update email address. please try later.";
            }
        } else {
            $message["text"] = "Invalid email address format.";
        }
    }
	if ((isset($_POST["current_password"]) && !empty($_POST["current_password"])) || (isset($_POST["password"]) && !empty($_POST["password"]))) {
		$current_password = $_POST["current_password"] ?? "";
		$new_password = $_POST["password"] ?? "";
		$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
		$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
		$stmt->execute();
		$userid = $stmt->fetch(PDO::FETCH_ASSOC)["id"];
		$stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
		$stmt->bindValue(":id", $userid);
		$stmt->execute();
		$user_password_hash = $stmt->fetchColumn();
		if (empty($current_password)) {
			$message["text"] = "Current password is required to change password.";
			$message["type"] = "danger";
		} elseif (empty($new_password)) {
			$message["text"] = "New password cannot be empty.";
			$message["type"] = "danger";
		} elseif (!password_verify($current_password, $user_password_hash)) {
			$message["text"] = "The current password provided is incorrect.";
			$message["type"] = "danger";
		} else {
			$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
			try {
				$stmt = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
				$stmt->bindValue(":password", $hashed_password);
				$stmt->bindValue(":id", $userid, PDO::PARAM_INT);
				$stmt->execute();
				session_regenerate_id(true);
			} catch (PDOException) {
				$message["text"] = "Failed to update password due to a system error.";
				$message["type"] = "danger";
			}
		}
	}
		$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
		$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
		$stmt->execute();
		$userid = $stmt->fetch(PDO::FETCH_ASSOC)["id"];
		$stmt = $pdo->prepare("UPDATE users SET email_auth_enabled = :enabled WHERE id = :id");
		$is_checked = 0;
		if (isset($_POST["enable_email_auth"]) && $_POST["enable_email_auth"] == "on") {
			$is_checked = 1;
		} else {
			$is_checked = 0;
		}
		$stmt->bindValue(":enabled", $is_checked, PDO::PARAM_INT);
		$stmt->bindValue(":id", $userid, PDO::PARAM_INT);
		$stmt->execute();
    if (empty($message["text"])) {
        $message["type"] = "success";
        $message["text"] = "Your profile has been successfully updated.";
    }
    $update_success = $message["type"] == "success" ? "true" : "false";
    }
}
if (isset($_GET['tab']) && $_GET['tab'] == "edit") {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->bindValue(":username", $username);
    $stmt->execute();
    $sql_result = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
        <title>My Profile - TurnApps</title>
        <meta name="robots" content="noindex, nofollow">
    </head>
    <body>
        <div class="container">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
            <div class="content">
                <div class="m-2"><ol class="breadcrumb-list breadcrumb"></ol></div>
                <h1>My Profile</h1>
                <?php if ($_GET['tab'] === "info"): ?>
                    <ul class="nav nav-underline">
                        <li class="nav-item">
                            <a class="nav-link active" aria-current="page" href="/user/my-profile?tab=info">Info</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/user/my-profile?tab=edit">Edit</a>
                        </li>
                    </ul>
                    <div class="card-header d-flex align-items-center p-3">
                        <div class="flex-shrink-0 me-3">
                        <a href="">
                            <img decoding="async" loading="lazy" 
                            src="<?php echo isset($sql_result['avatar']) && !empty($sql_result['avatar']) ? $sql_result['avatar'] : "/contents/images/no-profile-picture.jpg"; ?>" 
                            class="avatar user-1-avatar avatar-150 photo rounded-circle img-thumbnail" 
                            width="150" height="150" 
                            alt="Profile picture of @<?php echo htmlspecialchars($sql_result['username']); ?>">
                        </a>
                        </div>
    
                        <div class="flex-grow-1">
                            <h2 class="h4 mb-1">@<?php echo htmlspecialchars($sql_result['username']); ?></h2>
                            <div class="text-muted small mb-2">
                                <span class="activity">Last active: <?php echo isset($sql_result['last_active']) ? $sql_result['last_active'] : "Unknown"; ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="container py-4">
                        <h2 class="mb-4 pb-2 border-bottom">View Profile</h2>

                        <div class="card mb-4 shadow-sm">
                            <div class="card-header fw-bold">
                                Base
                            </div>

                            <div class="card-body p-0">
                                <table class="table table-striped table-borderless mb-0">
                                    <tbody>
                                        <tr>
                                            <th scope="row" class="col-md-4 text-muted border-end p-3">Name</th>
                        
                                            <td class="p-3">
                                                <?php echo isset($sql_result['display_name']) && !empty($sql_result['display_name']) ? htmlspecialchars($sql_result['display_name']) : htmlspecialchars($sql_result['username']); ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row" class="col-md-4 text-muted border-end p-3">Bio</th>
                                            <td class="p-3">
                                                <?php echo isset($sql_result['description']) && !empty($sql_result['description']) ? htmlspecialchars($sql_result['description']) : "No biography."; ?>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($_GET['tab'] === "edit"): ?>
                    <ul class="nav nav-underline">
                        <li class="nav-item">
                            <a class="nav-link" aria-current="page" href="/user/my-profile?tab=info">Info</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="/user/my-profile?tab=edit">Edit</a>
                        </li>
                    </ul>
                    <?php if (isset($message) && isset($message['text']) && !empty($message["text"])): ?>
                        <div class="alert alert-<?php echo $message['type'] === "error" ? "danger" : "success"; ?>"><?php echo htmlspecialchars($message['text']); ?></div>
                    <?php endif; ?>
                    <form method="post" action="?submit=true&tab=edit" enctype="multipart/form-data">
                    <div class="accordion m-3" id="profileEditAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#profileEditInformationAccordion" aria-expanded="false" aria-controls="flush-collapseOne">
                                    Information
                                </button>
                            </h2>
                            <div id="profileEditInformationAccordion" class="accordion-collapse collapse" data-bs-parent="#profileEditAccordion">
                                <div class="accordion-body">
                                    <div class="form-floating mb-3">
                                        <input type="text" readonly class="form-control" placeholder="User name" value="<?php echo htmlspecialchars($sql_result['username']); ?>" id="userName">
                                        <label for="userName">User name(you cannot change this)</label>
                                    </div>
                                    <h2>Basic information</h2>
                                    <div class="form-floating mb-3">
                                        <input type="text" name="display_name" class="form-control" placeholder="Display name" value="<?php echo isset($sql_result['display_name']) && !empty($sql_result['display_name']) ? htmlspecialchars($sql_result['display_name']) : ""; ?>" id="displayName">
                                        <label for="displayName">Display name</label>
                                    </div>
                                    <div class="form-floating mb-3">
                                        <textarea name="description" style="height: 160px;" class="form-control" placeholder="Biography" id="biography"><?php echo isset($sql_result['description']) && !empty($sql_result['description']) ? htmlspecialchars($sql_result['description']) : ""; ?></textarea>
                                        <label for="biography">Biography</label>
                                    </div>
                                    <h2>Avatar</h2>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="avatar" value="upload" id="avatarRadioOne" <?php echo isset($sql_result["avatar"]) && !is_null($sql_result["avatar"]) && str_starts_with($sql_result["avatar"], "/contents/avatars/") ? "checked" : ""; ?>>
                                        <label class="form-check-label" for="avatarRadioOne">
                                            Upload avatar: <input type="file" name="avatarUpload" class="form-control">
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="avatar" value="gravatar" id="avatarRadioTwo" <?php echo isset($sql_result["avatar"]) && !is_null($sql_result["avatar"]) && str_starts_with($sql_result["avatar"], "https://www.gravatar.com/avatar") ? "checked" : ""; ?>>
                                        <label class="form-check-label" for="avatarRadioTwo">
                                            Use gravatar
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="avatar" value="no" id="avatarRadioThree" <?php echo empty($sql_result["avatar"]) || !isset($sql_result["avatar"]) ? "checked" : ""; ?>>
                                        <label class="form-check-label" for="avatarRadioThree">
                                            No profile picture
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#profileEditSecurityAccordion" aria-expanded="false" aria-controls="profileEditSecurityAccordion">
                                    Security
                                </button>
                            </h2>
                            <div id="profileEditSecurityAccordion" class="accordion-collapse collapse" data-bs-parent="#profileEditAccordion">
                                <div class="accordion-body">
                                    <h2>Email</h2>
                                    <div class="alert alert-info">When change email address of this account, we will send confirmation mail. New address will enabled when click the link.</div>
                                    <div class="form-floating mb-3">
                                        <input type="email" name="email" autocomplete="email" class="form-control" required value="<?php echo $sql_result['email']; ?>" id="accountEmail" placeholder="info@example.com">
                                        <label for="accountEmail">Account Email</label>
                                    </div>
                                    <h2>Password</h2>
                                    <div class="alert alert-warning">To change password, Requires current password.</div>
                                    <div class="form-floating mb-3">
                                        <input type="password" class="form-control" autocomplete="current-password" name="current_password" placeholder="Current password" id="currentPassword">
                                        <label for="currentPassword">Current password</label>
                                    </div>
                                    <div class="form-floating mb-3">
                                        <input type="password" class="form-control" placeholder="New password" autocomplete="current-password" name="password" id="accountPassword">
                                        <label for="accountPassword">New password</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" name="enable_email_auth" type="checkbox" role="switch" id="enableEmailAuth" <?php echo $sql_result["email_auth_enabled"] == "1" ? "checked" : ""; ?>>
                                        <label class="form-check-label" for="enableEmailAuth">Enable email authentication</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="csrf_token" id="CSRFToken">
                    <button type="submit" class="btn btn-primary mb-3">Save changes</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
        </div>
<script>
    document.addEventListener("DOMContentLoaded", async function() {
        if (location.href.includes("update_success=true")) {
            return;
        }
        const response = await fetch("/apis/csrf-token.php");
        const data = await response.text();
        document.querySelector("#CSRFToken").value = data;
    });
</script>
    </body>
</html>