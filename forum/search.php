<?php
if (session_status() === PHP_SESSION_NONE) {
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

$search_query = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$results = array(
	"targets" => array(),
	"categories" => array(),
	"topics" => array(),
	"replies" => array()
);

if (!empty($search_query)) {
	$search_term = "%" . $search_query . "%";
	
	// 1. Search targets
	$stmt = $pdo->prepare("SELECT id, title FROM forum_targets WHERE title LIKE :search");
	$stmt->bindValue(":search", $search_term);
	$stmt->execute();
	$results["targets"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
	
	// 2. Search categories
	
	$stmt = $pdo->prepare("SELECT c.id, c.name, t.title AS target_name FROM forum_categories c JOIN forum_targets t ON c.target = t.id WHERE c.name LIKE :search");
	$stmt->bindValue(":search", $search_term);
	$stmt->execute();
	$results["categories"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
	
	// 3. Search topics
	
	$stmt = $pdo->prepare("SELECT t.id, t.title, t.content, t.user_id, t.category_id, c.name AS category_name, ft.title AS target_name FROM forum_topics t JOIN forum_categories c ON t.category_id = c.id JOIN forum_targets ft ON c.target = ft.id WHERE t.title LIKE :search OR t.content LIKE :search");
	$stmt->bindValue(":search", $search_term);
	$stmt->execute();
	$results["topics"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
	
	// 4. Search replies
	
	$stmt = $pdo->prepare("SELECT r.id, r.content, r.user_id, r.topic_id, t.title AS topic_title, c.name AS category_name, ft.title AS target_name FROM forum_reply r JOIN forum_topics t ON r.topic_id = t.id JOIN forum_categories c ON t.category_id = c.id JOIN forum_targets ft ON c.target = ft.id WHERE r.content LIKE :search");
	$stmt->bindValue(":search", $search_term);
	$stmt->execute();
	$results["replies"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width">
		<?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/head.html"); ?>
		<title>Search forum - TurnApps</title>
		<meta name="robots" content="noindex, nofollow">
	</head>
	<body>
		<div class="container">
			<?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/header.html"); ?>
			<div class="content">
				<h1>Forum search results for "<?php echo htmlspecialchars($_GET["q"]); ?>"</h1>
				<form method="get" action="/forum/search">
					<div class="d-flex flex-row">
						<input type="text" name="q" class="form-control" <?php echo null != $_GET["q"] && !empty($_GET["q"]) ? 'value="' . htmlspecialchars($_GET["q"]) . '"' : ""; ?>>
						<button type="submit" class="btn btn-primary">Search</button>
					</div>
				</form>
				<?php if (empty($search_query)): ?>
					<div class="alert alert-warning">Please enter a search term.</div>
				<?php else: ?>
					<?php
						$total_results = array_sum(array_map("count", $results));
						if ($total_results > 0):
					?>
						<p>Found <?php echo $total_results; ?> results across the forum.</p>
						<hr>
						<?php if ($results["targets"]): ?>
							<div class="card mb-4">
								<h2>Targets (<?php echo count($results["targets"]); ?>)</h2>
								<ul class="list-group list-group-flush">
									<?php foreach ($results["targets"] as $target): ?>
										<li class="list-group-item d-flex justify-content-between align-items-center">
											<a href="/forum/target?id=<?php echo $target["id"]; ?>">
												<?php echo htmlspecialchars($target["title"]); ?>
											</a>
											<span class="badge bg-secondary">Target</span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
						
						<?php if ($results["categories"]): ?>
							<div class="card mb-4">
								<div class="card-header bg-info text-white">
									<h2 class="h5 mb-0">Categories (<?php echo count($results["categories"]); ?>)</h2>
								</div>
								<ul class="list-group list-group-flush">
									<?php foreach ($results["categories"] as $category): ?>
										<li class="list-group-item d-flex justify-content-between align-items-center">
											<a href="/forum/category?id=<?php echo $category["id"]; ?>">
												<?php echo htmlspecialchars($category["name"]); ?>
											</a>
											<span class="badge bg-dark">Category</span>
											<span class="badge bg-dark">In target: <?php echo htmlspecialchars($category["target_name"]); ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
						
						<?php if ($results["topics"]): ?>
							<div class="card mb-4">
								<div class="card-header bg-info text-white">
									<h2 class="h5 mb-0">Topics (<?php echo count($results["topics"]); ?>)</h2>
								</div>
								<ul class="list-group list-group-flush">
									<?php foreach ($results["topics"] as $topic): ?>
										<li class="list-group-item d-flex justify-content-between align-items-center">
											<a href="/forum/topic?id=<?php echo $topic["id"]; ?>">
												<?php echo htmlspecialchars($topic["title"]); ?>
											</a>
											<span class="badge bg-dark">Topic</span>
											<span class="badge bg-dark">In <?php echo htmlspecialchars($topic["category_name"]); ?> (Target: <?php echo htmlspecialchars($topic["target_name"]); ?>)</span>
											<p class="mb-1 text-truncate"><?php echo mb_substr(htmlspecialchars(strip_tags($topic["content"])), 0, 150) . "..."; ?></p>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
						<?php if ($results["replies"]): ?>
							<div class="card mb-4">
								<div class="card-header bg-info text-white">
									<h2 class="h5 mb-0">Replies (<?php echo count($results["replies"]); ?>)</h2>
									<ul class="list-group list-group-flush">
										<?php foreach($results["replies"] as $reply): ?>
											<li class="list-group-item d-flex justify-content-between align-items-center">
												<a href="/forum/topic?id=<?php echo $reply["topic_id"]; ?>">
													<?php echo mb_substr(htmlspecialchars($reply["content"]), 0, 150, "UTF-8"); ?>
												</a>
												<span class="badge bg-dark">Reply</span>
												<span class="badge bg-dark">In <?php echo htmlspecialchars($reply["topic_title"]); ?> (Category: <?php echo htmlspecialchars($reply["category_name"]); ?>, Target: <?php echo htmlspecialchars($reply["target_name"]); ?>)</span>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</div>
						<?php endif; ?>
					<?php else: ?>
						<div class="alert alert-info">No results found.</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/footer.html"); ?>
		</div>
	</body>
</html>