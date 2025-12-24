<?php
$json = array(
	"success" => false,
	"version" => null,
	"download_url" => null,
	"message" => "An unexpected error occurred. please try later.",
	"status" => null
);
if (!headers_sent()) {
	header("Content-Type: application/json; charset=UTF-8");
} else {
	http_response_code(500);
	$json['message'] = "Headers already sent.";
	$json['status'] = http_response_code();
	echo json_encode($json);
	exit;
}

$target_app = $_GET['target'];
$is_update_check = $_GET['is_update_check'] ?? "false";
if ($is_update_check === "true") {
	$json['update_available'] = false;
	$current_version = $_GET['current_version'];
	if (empty($current_version)) {
		http_response_code(400);
		$json['success'] = false;
		$json['message'] = "Missing \"current_version\" paramater for update check.";
		$json['status'] = http_response_code();
		echo json_encode($json);
		exit;
	}
}
$ch = curl_init();
$token = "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";
$url = "https://api.github.com/repos/RealRosaYT/" . $target_app . "/releases/latest";
$headers = array(
	"User-Agent: TurnApps-API",
	"Accept: application/vnd.github+json",
	"Authorization: Bearer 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"
);
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
$response = curl_exec($ch);
$http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
$release_data = json_decode($response);

curl_close($ch);
if ($error) {
	http_response_code(500);
	$json['success'] = false;
	$json['version'] = null;
	$json['download_url'] = null;
	$json['message'] = "An unexpected error occurred: " . $error;
	$json['status'] = http_response_code();
} else {
	switch ($http_status) {
		case 200:
			http_response_code(200);
			$json['success'] = true;
			if (isset($is_update_check) && $is_update_check === "true") {
				if (version_compare($release_data->tag_name, $current_version) > 0) {
					$json['update_available'] = true;
					$json['message'] = "An update is available.";
					$json['status'] = http_response_code();
					$json['version'] = $release_data->tag_name;
					$json['download_url'] = $release_data->assets[0]->browser_download_url ?? null;
				} else {
					$json['update_available'] = false;
					$json['message'] = "Your version of application is up to date.";
					$json['status'] = http_response_code();
					$json['version'] = $release_data->tag_name;
					$json['download_url'] = $release_data->assets[0]->browser_download_url ?? null;
				}
			} else {
				$json['message'] = "Successfully get the latest version.";
				$json['status'] = http_response_code();
				$json['version'] = $release_data->tag_name;
				$json['download_url'] = $release_data->assets[0]->browser_download_url ?? null;
			}
			break;
		case 404:
			http_response_code(404);
			$json['success'] = false;
			$json['message'] = "Resource not found.";
			$json['status'] = http_response_code();
			break;
		case 401:
			http_response_code(401);
			$json['success'] = false;
			$json['message'] = "Authorization failed.";
			$json['status'] = http_response_code();
			break;
		default:
			http_response_code(500);
			$json['success'] = false;
			$json['message'] = "Unknown status code(from GitHub).";
			$json['status'] = http_response_code();
			break;
	}
}
echo json_encode($json);
exit;