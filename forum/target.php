<?php
$id = $_GET["id"];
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
$stmt = $pdo->prepare("SELECT * FROM forum_categories WHERE target = :id");
$stmt->bindValue(":id", $id);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare("SELECT * FROM forum_targets WHERE id = :id");
$stmt->bindValue(":id", $id);
$stmt->execute();
$target = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$target) {
	http_response_code(404);
	turnapps_die("Forum - Target not found", "Target not found.");
}

function create_slug($string) {
	return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string), '-'));
}
?>
<!DOCTYPE html>
<html lang="en">
    <head prefix="og: https://ogp.me/ns#">
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
        <title><?php echo htmlspecialchars($target["title"]); ?> - Forum - TurnApps</title>
        <meta property="og:type" content="website">
        <meta property="og:title" content="<?php echo htmlspecialchars($target["title"]); ?> - Forum - TurnApps">
        <meta property="og:description" content="<?php echo htmlspecialchars($target["description"]); ?>">
        <meta name="description" content="<?php echo htmlspecialchars($target["description"]); ?>">
        <meta property="og:site_name" content="TurnApps">
    </head>
    <body>
        <div class="container">
            <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/header.html"); ?>
            <div class="content">
                <h1><?php echo htmlspecialchars($target['title']); ?></h1>
				<form method="get" action="/forum/search">
					<div class="d-flex flex-row">
						<input type="text" name="q" class="form-control">
						<button type="submit" class="btn btn-primary">Search</button>
					</div>
				</form>
                <?php if ($categories): ?>
                    <?php foreach ($categories as $category): ?>
                        <div class="card mb-3">
                            <div class="card-body">
                            <h5 class="card-title"><a href="/forum/category/<?php echo $category["id"]; ?>/<?php echo create_slug($category["name"]); ?>"><?php echo htmlspecialchars($category['name']); ?></a></h5>
                            <p class="card-text"><?php echo htmlspecialchars($category['description']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">There is no categories.</div>
                <?php endif; ?>
            </div>
            <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>