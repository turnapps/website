<?php
if (session_status() == PHP_SESSION_NONE) {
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
$stmt = $pdo->prepare("SELECT * FROM forum_targets");
$stmt->execute();
$targets = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        <title>Forums - TurnApps</title>
        <meta property="og:url" content="https://turnapps.f5.si/forum/index.php"/>
        <meta property="og:type" content="website"/>
        <meta property="og:title" content="Forums - TurnApps"/>
        <meta property="og:description" content="PC-related forums and software support forums provided by TurnApps."/>
        <meta name="description" content="PC-related forums and software support forums provided by TurnApps."/>
        <meta property="og:site_name" content="TurnApps"/>
    </head>
    <body>
        <div class="container">
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
            <div class="content">
                <h1>Forums</h1>
				<form method="get" action="/forum/search">
					<div class="d-flex flex-row">
						<input type="text" name="q" class="form-control">
						<button type="submit" class="btn btn-primary">Search</button>
					</div>
				</form>
                    <?php foreach ($targets as $target): ?>
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title"><a href="/forum/target/<?php echo $target["id"]; ?>/<?php echo create_slug($target["title"]); ?>"><?php echo htmlspecialchars($target['title']); ?></a></h5>
                                <p class="card-text"><?php echo htmlspecialchars($target['description']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
            </div>
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>