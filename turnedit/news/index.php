<?php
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

$stmt = $pdo->prepare("SELECT * FROM news_articles WHERE is_published = 1 AND target = 'turnedit' ORDER BY created_at DESC LIMIT 40");
$stmt->execute();
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/head.html"); ?>
		<title>News - TurnEdit</title>
	</head>
	<body>
		<div class="container">
			<?php include_once($_SERVER["DOCUMENT_ROOT"] . "/turnedit/parts/header.html"); ?>
			<div class="content">
				<h1>News</h1>
				<div class="row row-cols-1 g-4">
				<?php foreach ($articles as $article): ?>
					<div class="col">
						<div class="card h-100 shadow-sm">
							<div class="card-body">
								<h6 class="card-subtitle mb-2 text-muted"><?php echo date("F jS, Y H:i", strtotime($article['updated_at'])); ?></h6>
								<h5 class="card-title font-weight-bold"><?php echo htmlspecialchars($article["title"]); ?></h5>
								<p class="card-text text-secondary"><?php echo mb_strimwidth(strip_tags($article["content"]), 0, 280, "...", "UTF-8"); ?></p>
								<a href="/turnedit/news/article?id=<?php echo $article["id"]; ?>" class="btn btn-primary">Continue reading</a>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
				</div>
			</div>
			<?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/footer.html"); ?>
		</div>
	</body>
</html>