<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
$username = $_GET["user"] ?? "";
$sql_result = null;
$pdo = null;
$message = array(
    "type" => "",
    "text" => ""
);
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

if (empty($username)) {
    http_response_code(404);
	turnapps_die("User not found", "User not found.");
}
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :username");
    $stmt->bindValue(":username", $username);
    $stmt->execute();
    $sql_result = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$sql_result) {
		http_response_code(404);
		turnapps_die("User not found", "User not found.");
	}
	$request_user_name = $sql_result["username"];
} catch (PDOException) {
    http_response_code(500);
	turnapps_die("Internal Server Error", "An internal error occurred. please try later.<br>if problem continue, contact to TurnApps administrator.");
}

$logged_in = isset($_SESSION["TURNAPPS_LOGGED_IN"]) && $_SESSION["TURNAPPS_LOGGED_IN"] ? true : false;
if ($logged_in && isset($_SESSION['TURNAPPS_USER_NAME']) && !empty($_SESSION['TURNAPPS_USER_NAME']) && $request_user_name === $_SESSION['TURNAPPS_USER_NAME']) {
    header("Location: /user/my-profile");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
        <title><?php
            if ($sql_result) {
                echo isset($sql_result['display_name']) && !empty($sql_result['display_name']) ? htmlspecialchars($sql_result['display_name']) . "'s profile" : htmlspecialchars($sql_result['username']) . "'s profile";
            } else {
                echo htmlspecialchars("User not found");
            }
        ?> - TurnApps</title>
    </head>
    <body>
        <div class="container">
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
            <div class="content">
                <h1><?php
                    if ($sql_result) {
                        echo isset($sql_result['display_name']) && !empty($sql_result['display_name']) ? htmlspecialchars($sql_result['display_name']) . "'s profile" : htmlspecialchars($sql_result['username']) . "'s profile";
                    } else {
                        echo htmlspecialchars("User not found");
                    }
                ?></h1>
                <?php if ($sql_result): ?>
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
                <?php else: ?>
                    <div class="alert alert-<?php echo $message['type']; ?>" role="alert">
                        <?php echo htmlspecialchars($message['text']); ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>