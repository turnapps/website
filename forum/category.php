<?php
$id = $_GET['id'];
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

if (!isset($_SESSION["csrf_token"])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$stmt = $pdo->prepare("SELECT * FROM forum_topics WHERE category_id = :id");
$stmt->bindValue(":id", $id);
$stmt->execute();
$topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare("SELECT * FROM forum_categories WHERE id = :id");
$stmt->bindValue(":id", $id);
$stmt->execute();
$category = $stmt->fetch(PDO::FETCH_ASSOC);
$users = [];
if ($topics) {
	$unique_user_ids = array_unique(array_column($topics, "user_id"));
	if (!empty($unique_user_ids)) {
		$placeholders = implode(",", array_fill(0, count($unique_user_ids), "?"));
		$stmt = $pdo->prepare("SELECT * FROM users WHERE id IN (" . $placeholders . ")");
		$stmt->execute($unique_user_ids);
		$user_data_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
		foreach ($user_data_list as $user_data) {
			$users[$user_data['id']] = $user_data;
		}
	}
}

if (!isset($_GET["create_topic"])) {
	if (!$category) {
		http_response_code(404);
		turnapps_die("Forum - Category not found", "Category not found.");
	}
}

$stmt = $pdo->prepare("SELECT * FROM forum_targets WHERE id = :id");
$stmt->bindValue(":id", $category["target"]);
$stmt->execute();
$target = $stmt->fetch(PDO::FETCH_ASSOC)["id"];

require_once($_SERVER["DOCUMENT_ROOT"] . "/assets/lib/htmlpurifier/HTMLPurifier.auto.php");
$config = HTMLPurifier_Config::createDefault();
$purifier = new HTMLPurifier($config);
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_GET["create_topic"]) && !empty($_GET["create_topic"]) && $_GET["create_topic"] === "true") {
	// Create topic
	if (empty($_POST["csrf_token"]) || !isset($_POST["csrf_token"]) || $_POST["csrf_token"] !== $_SESSION["csrf_token"]) {
		http_response_code(403);
		turnapps_die("Verification failed", "Request verification failed.");
	}
	$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
	$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
	$stmt->execute();
	$userid = $stmt->fetch(PDO::FETCH_ASSOC)["id"];
	$title = htmlspecialchars($_POST["title"]);
	$content = $purifier->purify($_POST["content"]);
	$stmt = $pdo->prepare("INSERT INTO forum_topics (category_id, user_id, title, content, target, created_at, last_post_at) VALUES (:id, :userid, :title, :content, :target, NOW(), NOW())");
	$stmt->bindValue(":id", $id, PDO::PARAM_INT);
	$stmt->bindValue(":userid", $userid, PDO::PARAM_INT);
	$stmt->bindValue(":title", $title);
	$stmt->bindValue(":content", $content);
	$stmt->bindValue(":target", $target, PDO::PARAM_INT);
	$stmt->execute();
	header("Location: /forum/category.php?id=" . $id);
	exit;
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
		<title><?php echo $category["name"]; ?> - Forum - TurnApps</title>
		<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.min.css" rel="stylesheet" />
		
	</head>
	<body>
		<div class="container">
			<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/header.html"); ?>
			<div class="content">
				<h1><?php echo htmlspecialchars($category['name']); ?></h1>
				<form method="get" action="/forum/search">
					<div class="d-flex flex-row">
						<input type="text" name="q" class="form-control">
						<button type="submit" class="btn btn-primary">Search</button>
					</div>
				</form>
				<div class="new-topic border p-2 bg-body rounded shadow-sm">
					<?php if (isset($_SESSION['TURNAPPS_LOGGED_IN']) && $_SESSION['TURNAPPS_LOGGED_IN'] === true): ?>
						<button class="btn btn-secondary w-100" type="button" data-bs-toggle="collapse" data-bs-target="#newTopicCollapse" aria-expanded="false" aria-controls="newTopicCollapse">Create new topic</button>
						<div class="collapse mt-3" id="newTopicCollapse"><div class="card card-body">
						<form method="POST" action="?create_topic=true&id=<?php echo $id; ?>">
							<input type="hidden" name="csrf_token" id="CSRFToken" value="<?php echo $_SESSION["csrf_token"]; ?>">
							<div class="form-floating mb-3">
								<input type="text" maxlength="250" name="title" id="topicTitle" class="form-control" placeholder="Topic Title">
								<label for="topicTitle">Topic Title(Maximum length: 250)</label>
							</div>
							<textarea name="content" id="editorHTML" style="display: none;" required></textarea>
							<div id="editor" class="mb-3" style="height: 450px;"></div>
							<button type="submit" class="btn btn-primary">Create topic</button>
						</form>
						</div></div>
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
                            const content = initialContent || document.querySelector(textareaId).value;
                            if (content) {
                                quillInstance.clipboard.dangerouslyPasteHTML(0, content);
                            }
                        }
                        quill.on("text-change", (delta, oldDelta, source) => {
                            document.querySelector("#editorHTML").value = quill.getSemanticHTML();
                        });
						async function loadCsrfToken(inputId, endpoint = "/apis/csrf-token.php") {
                            var response = await fetch(endpoint);
                            var text = await response.text();
                            const inputField = document.querySelector(inputId);
                            if (inputField) {
                                inputField.value = text;
                            }
                        }
                        document.addEventListener("DOMContentLoaded", async function() {
                        });
						</script>
					<?php else: ?>
						<a href="/user/login.php?redirect=%2Fforum%2Fcategory.php%3Fid%3D<?php echo $id; ?>" class="btn btn-primary mb-3">Login to create new topic</a>
					<?php endif; ?>
				</div>
				<?php if ($topics): ?>
				<h6 class="border-bottom pb-2 mb-3">Topics</h6>
				<div class="topics m-2 p-1 bg-body rounded shadow-sm">
					<?php foreach ($topics as $topic): ?>
					<?php
						$user_info = $users[$topic['user_id']] ?? ['username' => "Anonymous", "avatar" => "/contents/images/no-profile-picture.jpg"];
						if (isset($_SESSION["TURNAPPS_LOGGED_IN"]) && $_SESSION["TURNAPPS_LOGGED_IN"] == true) {
							$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
							$stmt->bindValue(":username", $_SESSION["TURNAPPS_USER_NAME"]);
							$stmt->execute();
							$current_user_id = $stmt->fetch(PDO::FETCH_ASSOC)["id"];
						}
					?>
						<div class="d-flex p-2 col-12 col-lg-7 gap-2 gap-lg-3 pe-1 align-items-start forum-topic-item">
							<div class="flex-shrink-0 position-relative">
								<a class="text-decoration-none" href="/user/view-profile?user=<?php echo $topic["user_id"]; ?>">
									<img title="<?php echo isset($user_info['display_name']) && !empty($user_info['display_name']) ? htmlspecialchars($user_info['display_name']) : $user_info['username']; ?>" class="avatar avatar-tooltip avatar-rounded rounded-circle" alt="<?php echo isset($user_info['display_name']) && !empty($user_info['display_name']) ? htmlspecialchars($user_info['display_name']) : $user_info['username']; ?>" src="<?php echo $user_info["avatar"]; ?>" style="width: 40px;height: 40px;" itemprop="image">
								</a>
								<?php if (isset($_SESSION['TURNAPPS_LOGGED_IN']) && $_SESSION['TURNAPPS_LOGGED_IN'] === true && isset($current_user_id) && $topic["user_id"] == $current_user_id): ?>
									<div class="d-flex flex-row m-2">
									<form method="POST" action="/forum/delete-topic">
										<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
										<input type="hidden" name="id" value="<?php echo $topic["id"]; ?>">
										<button type="submit" class="btn btn-sm btn-danger m-2 delete-topic">Delete topic</button>
									</form>
									<button type="button" class="btn btn-primary btn-sm m-2" data-bs-toggle="modal" data-bs-target="#editTopicModal-<?php echo $topic["id"]; ?>">
										Edit
									</button>
									</div>
									<form method="POST" action="/forum/edit-topic">
									<input type="hidden" name="csrf_token" value="<?php echo $_SESSION["csrf_token"]; ?>">
									<input type="hidden" name="id" value="<?php echo $topic["id"]; ?>">
									<div class="modal fade" id="editTopicModal-<?php echo $topic["id"]; ?>" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
										<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
											<div class="modal-content">
												<div class="modal-header">
													<h1 class="modal-title fs-5">Edit "<?php echo htmlspecialchars($topic["title"]); ?>"</h1>
													<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
												</div>
												
												<div class="modal-body">
													<div class="form-floating mb-3">
													<input type="text" id="editTopicTitle-<?php echo $topic["id"]; ?>" name="title" placeholder="Title" class="form-control" value="<?php echo htmlspecialchars($topic["title"]); ?>" required>
													<label for="editTopicTitle-<?php echo $topic["id"]; ?>">Title</label>
													</div>
													<textarea name="content" id="topicEditorHTML-<?php echo $topic["id"]; ?>" class="form-control" style="display: none;"><?php echo htmlspecialchars($topic["content"]); ?></textarea>
													<div class="m-2" id="topicEditor-<?php echo $topic["id"]; ?>" style="height: 400px;"></div>
												</div>
												<div class="modal-footer">
													<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
													<button type="submit" class="btn btn-primary">Save changes</button>
												</div>
											</div>
										</div>
									</div>
									</form>
									<script>
										var topicDeleteButtons = document.querySelectorAll(".delete-topic");
										topicDeleteButtons.forEach(btn => {
											btn.addEventListener("click", function(event) {
												event.preventDefault();
												var result = confirm("Are you sure want to delete this topic?");
												if (result) {
													btn.closest("form").submit();
												}
											});
										});
									var editModal_<?php echo $topic["id"]; ?> = document.getElementById("editTopicModal-<?php echo $topic["id"]; ?>");
									editModal_<?php echo $topic["id"]; ?>.addEventListener("shown.bs.modal", function() {
										if (!editModal_<?php echo $topic["id"]; ?>.dataset.quillInitialized) {
											const TopicQuill_<?php echo $topic["id"]; ?> = new Quill("#topicEditor-<?php echo $topic["id"]; ?>", {
												theme: "snow",
												modules: {
													toolbar: toolbarOptions
												}
											});
											const initialContent = document.querySelector("#topicEditorHTML-<?php echo $topic["id"]; ?>").value;
											TopicQuill_<?php echo $topic["id"]; ?>.clipboard.dangerouslyPasteHTML(0, initialContent);
											TopicQuill_<?php echo $topic["id"]; ?>.on("text-change", (delta, oldDelta, source) => {
												document.querySelector("#topicEditorHTML-<?php echo $topic["id"]; ?>").value = TopicQuill_<?php echo $topic["id"]; ?>.root.innerHTML;
											});
											editModal_<?php echo $topic["id"]; ?>.dataset.quillInitialized = true;
											editModal_<?php echo $topic["id"]; ?>.quillInstance = TopicQuill_<?php echo $topic["id"]; ?>;
										}
									});
									</script>
								<?php endif; ?>
							</div>
							<div class="d-flex flex-row m-2">
							<div class="flex-grow-1 d-flex flex-wrap m-1 gap-1 position-relative w-100">
								<h3 class="title text-break fs-5 fw-semibold m-0 tracking-tight w-100"><a class="text-reset" href="/forum/topic/<?php echo $topic["id"]; ?>/<?php echo create_slug($topic["title"]); ?>"><?php echo htmlspecialchars($topic["title"]); ?></a></h3>
							</div>
							<div class="d-flex gap-1 m-1 d-block">
								<span class="badge text-body border stats text-xs text-muted py-auto my-auto"><svg style="margin: 10px;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chat-left" viewBox="0 0 16 16"><path d="M14 1a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H4.414A2 2 0 0 0 3 11.586l-2 2V2a1 1 0 0 1 1-1zM2 0a2 2 0 0 0-2 2v12.793a.5.5 0 0 0 .854.353l2.853-2.853A1 1 0 0 1 4.414 12H14a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2z"/></svg><span class="fw-normal"><?php echo $topic["replies_count"]; ?></span></span>
							</div>
							<div class="d-flex gap-1 m-1 d-block">
								<span class="badge text-body border stats text-xs text-muted py-auto my-auto" style="height: fit-content;"><?php echo date("F jS, Y H:i", strtotime($topic["last_post_at"])); ?></span>
							</div>
							</div>
						</div>
						<hr>
					<?php endforeach; ?>
				</div>
				<?php else: ?>
					<div class="alert alert-info">There is no topics.</div>
				<?php endif; ?>
			</div>
			<?php include_once($_SERVER['DOCUMENT_ROOT'] . "/parts/footer.html"); ?>
		</div>
	</body>
</html>