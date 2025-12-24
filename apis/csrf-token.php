<?php
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}

header("Content-Type: text/plain; charset=UTF-8");

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
echo $_SESSION['csrf_token'];
exit;