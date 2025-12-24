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
require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/lib/htmlpurifier/HTMLPurifier.auto.php");
$config = HTMLPurifier_Config::createDefault();
$purifier = new HTMLPurifier($config);
if (!isset($_SESSION["TURNAPPS_USER_NAME"]) || !isset($_SESSION["TURNAPPS_LOGGED_IN"]) || !$_SESSION["TURNAPPS_LOGGED_IN"]) {
    http_response_code(403);
    turnapps_die("Access denied", "Sorry, you are not allowed to manage news.");
}
if (!isset($_SESSION["csrf_token"])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Fetch user
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
$stmt->execute();
$post_user = $stmt->fetch(PDO::FETCH_ASSOC);
$allowed_roles = array("admin", "contributor");
if (!in_array($post_user["role"], $allowed_roles)) {
    http_response_code(403);
    turnapps_die("Access denied", "Sorry, you are not allowed to manage news.");
}
$action = $_GET["action"] ?? "list";
$article_id = $_GET["id"] ?? null;
$message = array(
    "type" => "",
    "text" => ""
);
$article = array(
    "title" => "",
    "content" => "",
    "is_published" => 0,
    "target" => ""
);
$page_title = "Manage news";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submitted_token = $_POST["csrf_token"] ?? "";
    if (empty($submitted_token) || !isset($_SESSION["csrf_token"]) || $submitted_token !== $_SESSION["csrf_token"]) {
        http_response_code(403);
        die("Request verification failed.");
    }
    $title = trim($_POST["title"] ?? "");
    $content = $_POST["content"] ?? "";
    $is_published = isset($_POST["is_published"]) ? 1 : 0;
    $user_id = $post_user["id"];
    $target = $_POST["target"];
    if (empty($title) || empty($content) || empty($target)) {
        $message["type"] = "danger";
        $message["text"] = "Title and content and target is required.";
        $article = $_POST;
    } else {
        try {
            if ($action === "new") {
                $stmt = $pdo->prepare("INSERT INTO news_articles (user_id, title, content, target, is_published, created_at, updated_at) VALUES (:user_id, :title, :content, :target, :is_published, NOW(), NOW())");
                $stmt->execute([":user_id" => $post_user["id"], ":title" => $title, ":content" => $content, ":target" => $target, ":is_published" => $is_published]);
                $new_id = $pdo->lastInsertId();
                header("Location: /admin/news-manager.php?action=edit&id=" . $new_id . "&msg=posted");
                exit;
            } elseif ($action === "edit") {
                $stmt = $pdo->prepare("UPDATE news_articles SET title = :title, content = :content, target = :target, is_published = :is_published, updated_at = NOW() WHERE id = :id");
                $stmt->execute([":title" => $title, ":content" => $content, ":target" => $target, ":is_published" => $is_published, ":id" => $article_id]);
                $message["type"] = "success";
                $message["text"] = "Successfully updated article.";
            }
        } catch (PDOException $e) {
            $message["type"] = "danger";
            $message["text"] = "An internal error has occurred. please try again.";
			echo $e->getMessage();
        }
    }
}

if ($action === "edit" && $article_id) {
    $page_title = "Edit news - ";
    try {
        $stmt = $pdo->prepare("SELECT * FROM news_articles WHERE id = :id");
        $stmt->bindValue(":id", $article_id);
        $stmt->execute();
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$article) {
			die("The specified article isn't found.");
        }
        $page_title .= $article['title'];
    } catch (PDOException) {
        $message["type"] = "danger";
        $message["text"] = "Failed to load data.";
    }
} elseif ($action === "new") {
    $page_title = "New article";
} elseif ($action === "list") {
    $page_title = "Manage news";
    try {
        $stmt = $pdo->prepare("SELECT * FROM news_articles ORDER BY updated_at DESC");
        $stmt->execute();
        $articles_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException) {
        $message["type"] = "danger";
        $message["text"] = "Failed to load articles.";
    }
    if (isset($_GET["msg"]) && $_GET["msg"] === "posted") {
        $message["type"] = "success";
        $message["text"] = "Successfully posted the article.";
    }
} elseif ($action === "delete" && $article_id) {
	try {
		$stmt = $pdo->prepare("DELETE FROM news_articles WHERE id = :id");
		$stmt->bindValue(":id", $article_id);
		$stmt->execute();
		header("Location: /admin/news-manager.php?msg=deleted");
		exit;
	} catch (PDOException) {
		$message["type"] = "danger";
		$message['text'] = "An internal error occurred while deletion. please try later.";
		$action = "list";
	}
} else {
    http_response_code(404);
    die("Invalid action.");
}

if ($action === "list" && isset($_GET['msg']) && $_GET['msg'] === "deleted") {
	$message["type"] = "success";
	$message["text"] = "Successfully deleted the news.";
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/head.html"); ?>
        <title><?php echo htmlspecialchars($page_title); ?> - Admin - TurnApps</title>
        <style>
            .article-status-draft { color: orange; font-weight: bold; }
            .article-status-published { color: green; font-weight: bold; }
        </style>
        <meta name="robots" content="noindex, nofollow">
        <meta name="viewport" content="width=device-width">
        <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet" />
    </head>
    <body>
        <div class="container">
            <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/header.html"); ?>
            <div class="content">
                <h1><?php echo htmlspecialchars($page_title); ?></h1>
                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($message["type"]); ?>" role="alert">
                        <?php echo htmlspecialchars($message['text']); ?>
                    </div>
                <?php endif; ?>
                <?php if ($action === "list"): ?>
                    <p><a href="?action=new" class="btn btn-primary">New article</a></p>
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Updated at</th>
                                <th>Target</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($articles_list)): ?>
                                <?php foreach ($articles_list as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['id']); ?></td>
                                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                                        <td>
                                            <?php if ($item['is_published']): ?>
                                                <span class="article-status-published">Published</span>
                                            <?php else: ?>
                                                <span class="article-status-draft">Draft</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date("F jS, Y H:i", strtotime($item['updated_at'])); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst(trim($item['target']))); ?></td>
                                        <td>
                                            <a href="?action=edit&id=<?php echo $item['id']; ?>" class="btn btn-sm btn-info">Edit</a>
                                            <a href="?action=delete&id=<?php echo $item["id"]; ?>" class="btn btn-sm btn-danger news-delete">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5">No articles.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
					<script>
						const newsDelete = document.querySelectorAll(".news-delete");
						newsDelete.forEach(deleteBtn => {
							deleteBtn.addEventListener("click", function(event) {
								event.preventDefault();
								var result = confirm("Are you sure want to delete this news? THIS CANNOT BE UNDONE!");
								if (result == true) {
									window.location.href = deleteBtn.href;
								}
							});
						});
					</script>
                <?php elseif ($action === "new" || $action === "edit"): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" id="CSRFToken" value="<?php echo $_SESSION["csrf_token"]; ?>">
                        <div class="mb-3 form-floating">
                            <input type="text" class="form-control" placeholder="Title" id="title" name="title" value="<?php echo htmlspecialchars($article['title'] ?? ""); ?>" required>
                            <label for="title">Title</label>
                        </div>
                        <textarea id="editorHTML" name="content" style="display: none;"><?php echo isset($article['content']) && !empty($article['content']) ? htmlspecialchars($purifier->purify($article["content"])) : ""; ?></textarea>
                        <div id="editor" class="mb-3" style="height: 450px;"></div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" name="is_published" value="0" <?php echo ($article['is_published'] ?? 0) ? "checked" : ""; ?> type="checkbox" role="switch" id="publishedSwitch">
                            <label class="form-check-label" for="publishedSwitch">Published</label>
                        </div>
                        <div class="form-floating mb-3">
                            <select class="form-select" name="target" id="floatingSelect" aria-label="Floating label select example" required>
                                <option selected>Select</option>
                                <option value="turnapps" <?php echo ($article['target'] ?? "") === "turnapps" ? "selected" : ""; ?>>TurnApps</option>
                                <option value="turnedit" <?php echo ($article['target'] ?? "") === "turnedit" ? "selected" : ""; ?>>TurnEdit</option>
                            </select>
                            <label for="floatingSelect">Target: </label>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <?php echo ($action === "edit") ? "Update article" : "Post article"; ?>
                        </button>
                        <a href="?action=list" class="btn btn-secondary">Back to list</a>
                    </form>
					<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
					<script src="/assets/js/quill-image-resize.js"></script>
                    <script>
                        const toolbarOptions = [
  ['bold', 'italic', 'underline', 'strike'],        // toggled buttons
  ['blockquote', 'code-block'],
  ['link', 'image', 'video', 'formula'],

  [{ 'header': 1 }, { 'header': 2 }],               // custom button values
  [{ 'list': 'ordered'}, { 'list': 'bullet' }, { 'list': 'check' }],
  [{ 'script': 'sub'}, { 'script': 'super' }],      // superscript/subscript
  [{ 'indent': '-1'}, { 'indent': '+1' }],          // outdent/indent
  [{ 'direction': 'rtl' }],                         // text direction

  [{ 'size': ['small', false, 'large', 'huge'] }],  // custom dropdown
  [{ 'header': [1, 2, 3, 4, 5, 6, false] }],

  [{ 'color': [] }, { 'background': [] }],          // dropdown with defaults from theme
  [{ 'font': [] }],
  [{ 'align': [] }],

  ['clean']                                         // remove formatting button
];
                        const quill = new Quill('#editor', {
                            theme: 'snow',
                            modules: {
                                toolbar: toolbarOptions,
								imageResize: {}
                            }
                        });
                        function loadQuillContent(quillInstance, textareaId, initialContent) {
                            const content = initialContent || document.getElementById(textareaId).value;
                            if (content) {
                                quillInstance.clipboard.dangerouslyPasteHTML(0, content);
                            }
                        }
                        quill.on("text-change", (delta, oldDelta, source) => {
                            document.querySelector("#editorHTML").value = quill.getSemanticHTML();
                        });
                        <?php if ($action === "edit" && !empty($article['content'])): ?>
                            const initialHtml = `<?php echo addslashes($article['content']); ?>`;
                            quill.clipboard.dangerouslyPasteHTML(0, initialHtml);
                        <?php endif; ?>
                    </script>
                    <script>
                    </script>
                <?php endif; ?>
            </div>
            <?php include_once($_SERVER["DOCUMENT_ROOT"] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>