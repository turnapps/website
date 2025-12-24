<?php
header("Content-Type: application/json; charset=UTF-8");

if (session_status() == PHP_SESSION_NONE) {
	session_start();
}

function sanitize_input($data) {
	$data = trim($data);
	$data = stripslashes($data);
	$data = htmlspecialchars($data);
	return $data;
}

$response = array(
	"success" => false,
	"message" => "Something went wrong. please try later.",
	"status_code" => null
);

if ($_SERVER['REQUEST_METHOD'] !== "POST") {
	http_response_code(405);
	$response['message'] = "The request method should be POST.";
	$response['status_code'] = http_response_code();
	echo json_encode($response);
	exit;
}

$submitted_csrf_token = sanitize_input($_POST['csrftoken']);
$session_token = $_SESSION['csrf_token'] ?? '';

if (empty($submitted_csrf_token) || $submitted_csrf_token !== $session_token) {
	http_response_code(403);
	$response['message'] = "Request verification has failed.";
	$response['status_code'] = http_response_code();
	echo json_encode($response);
	exit;
}

unset($_SESSION['csrf_token']);

$datas = array();
$names = array();

foreach ($_POST as $key => $value) {
	if ($key === "csrftoken") {
		continue;
	}
	$safe_data = htmlspecialchars($value);
	array_push($datas, $safe_data);
	array_push($names, htmlspecialchars($key));
}

$to = "suzkin52655@gmail.com";
$subject = "Contact from TurnApps websites";
$body = "A contact has sent to TurnApps websites.\n";

$body .= "-------------------------------------\n";
for ($i = 0; $i < count($names); $i++) {
	$body .= ucfirst($names[$i]) . ": " . $datas[$i] . "\n";
}
$body .= "-------------------------------------\n";

$from = "no-reply@turnapps.f5.si";
$headers = "From: " . $from . "\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\n";

mb_internal_encoding("UTF-8");

$mail_sent = mb_send_mail($to, $subject, $body, $headers);

if ($mail_sent) {
	http_response_code(200);
	$response['success'] = true;
	$response['message'] = "Thanks for submitting! it has sent.";
	$response['status_code'] = http_response_code();
} else {
	http_response_code(500);
	$response['success'] = false;
	$response['message'] = "Something went wrong. please try later.";
	$response['status_code'] = http_response_code();
}

echo json_encode($response);
exit;