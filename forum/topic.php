<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/error-handler.php");
$id = $_GET['id'] ?? null;
if (!isset($_GET["reply_to"])) {
	if (empty($id) || !is_numeric($id) || $id <= 0) {
		http_response_code(400);
		turnapps_die("Invalid ID", "Invalid ID specified.");
	}
}
$id = (int)$id;
    session_start();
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
if (!isset($_SESSION["csrf_token"])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$stmt = $pdo->prepare("SELECT * FROM forum_topics WHERE id = :id");
$stmt->bindValue(":id", $id);
$stmt->execute();
$topic = $stmt->fetch(PDO::FETCH_ASSOC);
if (!isset($_GET["reply_to"])) {
	if (!$topic) {
		http_response_code(404);
		turnapps_die("Forum - Topic not found", "Topic not found.");
	}
}

$stmt = $pdo->prepare("SELECT * FROM forum_reply WHERE topic_id = :id ORDER BY created_at ASC");
$stmt->bindValue(":id", $id, PDO::PARAM_INT);
$stmt->execute();
$replies = $stmt->fetchAll(PDO::FETCH_ASSOC);

$user_ids = [(int)$topic['user_id']];
foreach ($replies as $reply) {
	$user_ids[] = (int)$reply['user_id'];
}
$unique_user_ids = array_unique($user_ids);

$users = [];
if (!empty($unique_user_ids)) {
	$placeholders = implode(",", array_fill(0, count($unique_user_ids), "?"));
	$stmt = $pdo->prepare("SELECT * FROM users WHERE id IN (" . $placeholders . ")");
	$stmt->execute($unique_user_ids);
	foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $user_data) {
		$users[$user_data["id"]] = $user_data;
	}
}

require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/lib/htmlpurifier/HTMLPurifier.auto.php");
$config = HTMLPurifier_Config::createDefault();
$purifier = new HTMLPurifier($config);

$is_logged_in = isset($_SESSION['TURNAPPS_LOGGED_IN']) && $_SESSION["TURNAPPS_LOGGED_IN"];
if ($_SERVER['REQUEST_METHOD'] === "POST" && $is_logged_in && isset($_GET['reply_to']) && $_GET['reply_to'] === "true") {
	// Reply
	if (!isset($_POST["csrf_token"]) || empty($_POST["csrf_token"]) || $_SESSION["csrf_token"] != $_POST["csrf_token"]) {
		http_response_code(403);
		die("Request verification failed.");
	}
	unset($_SESSION["csrf_token"]);
	$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
	$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
	$stmt->execute();
	$user_result = $stmt->fetch(PDO::FETCH_ASSOC);
	$userid = $user_result["id"];
	$topic_id = $_POST["topic_id"];
	$content = $purifier->purify($_POST["content"]);
	$stmt = $pdo->prepare("INSERT INTO forum_reply (topic_id, user_id, content, created_at, updated_at) VALUES (:topic_id, :user_id, :content, NOW(), NOW())");
	$stmt->bindValue(":topic_id", $topic_id, PDO::PARAM_INT);
	$stmt->bindValue(":user_id", $userid, PDO::PARAM_INT);
	$stmt->bindValue(":content", $content);
	$stmt->execute();
	$stmt = $pdo->prepare("UPDATE forum_topics SET replies_count = replies_count + 1 WHERE id = :id");
	$stmt->bindValue(":id", $topic_id, PDO::PARAM_INT);
	$stmt->execute();
	header("Location: /forum/topic.php?id=" . $topic_id);
	exit;
}
if ($is_logged_in) {
	$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
	$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
	$stmt->execute();
	$user_result = $stmt->fetch(PDO::FETCH_ASSOC);
	$user_id = $user_result["id"];
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width">
        <?php include_once($_SERVER['DOCUMENT_ROOT'] .  "/parts/head.html"); ?>
        <title><?php echo htmlspecialchars($topic["title"]); ?> - Forum - TurnApps</title>
		<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.min.css" rel="stylesheet" />
    </head>
    <body>
        <div class="container">
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
            <div class="content">
                <h1><?php echo htmlspecialchars($topic["title"]); ?></h1>
				<form method="get" action="/forum/search">
					<div class="d-flex flex-row">
						<input type="text" name="q" class="form-control">
						<button type="submit" class="btn btn-primary">Search</button>
					</div>
				</form>
                <div class="card-mb-4 border-primary">
					<div class="card-header text-white">
						<div class="d-flex align-items-center">
							<?php $creator = $users[$topic['user_id']] ?? ["username" => "Anonymous", "avatar" => "/contents/images/no-profile-picture.jpg"]; ?>
							<img src="<?php echo $creator["avatar"]; ?>" alt="<?php echo isset($creator["display_name"]) && !empty($creator["display_name"]) ? htmlspecialchars($creator["display_name"]) : htmlspecialchars($creator["username"]); ?>'s avatar" class="rounded-circle me-2" style="width: 30px; height: 30px;">
							<strong><?php echo isset($creator["display_name"]) && !empty($creator["display_name"]) ? htmlspecialchars($creator["display_name"]) : htmlspecialchars($creator["username"]); ?></strong>
							<small class="ms-auto">Posted: <?php echo date("F jS, Y H:i", strtotime($topic["created_at"])); ?></small>
						</div>
					</div>
					<div class="card-body">
						<p class="card-text"><?php echo nl2br($purifier->purify($topic["content"])); ?></p>
					</div>
				</div>
				<h3 class="mb-3">Replies (<?php echo count($replies); ?>)</h3>
				<?php if ($replies): ?>
					<?php foreach ($replies as $reply): ?>
						<?php $poster = $users[$reply["user_id"]] ?? ["username" => "Anonymous", "avatar" => "/contents/images/no-profile-picture.jpg"]; ?>
						<div class="card mb-3" id="reply-<?php echo $reply["id"]; ?>">
							<div class="card-body d-flex">
								<div class="flex-shrink-0 text-center me-3">
									<img src="<?php echo $poster["avatar"]; ?>" alt="<?php echo isset($poster["display_name"]) && !empty($poster["display_name"]) ? htmlspecialchars($poster["display_name"]) : htmlspecialchars($poster["username"]); ?>'s avatar" class="rounded-circle me-2" style="width: 30px; height: 30px;">
									<small class="d-block"><?php echo isset($poster["display_name"]) && !empty($poster["display_name"]) ? htmlspecialchars($poster["display_name"]) : htmlspecialchars($poster["username"]); ?></small>
									<?php if ($is_logged_in && $reply["user_id"] == $user_id): ?>
									<form method="POST" action="/forum/delete-reply.php">
										<input type="hidden" value="<?php echo $reply["id"]; ?>" name="id">
										<input type="hidden" id="DeleteReplyCSRFToken" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
										<button type="submit" class="btn btn-sm btn-danger delete-reply">Delete reply</button>
									</form>
									<?php endif; ?>
								</div>
								<div class="flex-grow-1 m-3">
									<small class="text-muted float-end">Posted: <?php echo date("F jS, Y H:i", strtotime($reply["created_at"])); ?></small>
									<p><?php echo nl2br($purifier->purify($reply["content"])); ?></p>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				<?php else: ?>
					<div class="alert alert-info mb-3">There is no replies.</div>
				<?php endif; ?>
				<hr>
				<?php if ($is_logged_in): ?>
					<h3>Post a reply</h3>
					<form method="post" action="?reply_to=true">
						<input type="hidden" name="csrf_token" id="CSRFToken" value="<?php echo $_SESSION["csrf_token"]; ?>">
						<input type="hidden" name="topic_id" value="<?php echo $topic["id"]; ?>">
						<div class="mb-3">
							<textarea name="content" id="editorHTML" style="display: none;" class="form-control" placeholder="Your Reply" required></textarea>
							<div id="editor" class="mb-3" style="height: 450px;"></div>
						</div>
						<button class="btn btn-primary" type="submit">Reply</button>
					</form>
                    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.min.js"></script>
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
								ImageResize: {
									modules: [ 'Resize', 'DisplaySize', 'Toolbar' ]
								}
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
						var deleteReply = document.querySelectorAll(".delete-reply");
						deleteReply.forEach(btn => {
							btn.addEventListener("click", function(event) {
								event.preventDefault();
								var result = confirm("Are you sure want to delete this reply?");
								if (result) {
									btn.closest("form").submit();
								}
							});
						});
						</script>
				<?php else: ?>
					<div class="alert alert-warning">To post a reply, you must logged in on this website.<br><a class="btn btn-primary m-1" href="/user/login.php">Login</a></div>
				<?php endif; ?>
            </div>
            <?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
        </div>
    </body>
</html>