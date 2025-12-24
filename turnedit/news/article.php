<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
if (!is_numeric($_GET["id"])) {
    http_response_code(404);
    turnapps_die("Article not found", "Article not found.");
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
$stmt = $pdo->prepare("SELECT * FROM news_articles WHERE id = :id AND is_published = 1");
$stmt->bindValue(":id", $_GET["id"], PDO::PARAM_INT);
$stmt->execute();
$article = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$article) {
    http_response_code(404);
	turnapps_die("Article not found", "Article not found or not published yet.");
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
        <title><?php echo htmlspecialchars($article['title']); ?> - News - TurnEdit</title>
    </head>
    <body>
        <div class="container">
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/turnedit/parts/header.html"); ?>
            <div class="content">
                <a href="/turnedit/news/">← Back</a>
                <h1><?php echo htmlspecialchars($article['title']); ?></h1>
                <p class="text-muted">Published at <time><?php echo date("F jS, Y H:i", strtotime($article['created_at'])); ?></time></p>
                <p class="text-muted">Updated at <time><?php echo date("F jS, Y H:i", strtotime($article['updated_at'])); ?></time></p>
                <div class="article-content">
                    <?php echo $article["content"]; ?>
                </div>
            </div>
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>