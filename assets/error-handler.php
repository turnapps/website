<?php
/*
  Fatal Error handler
  This code handles fatal error, and dispalys error message to user.
*/

// Check there has been fatal Error
function is_fatal_error($type) {
	return in_array($type, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true);
}

const TURNAPPS_ERROR_CSS = '<style>:root{--bg:#0b0e14;--card-bg:#161b22;--text:#c9d1d9;--accent:#f85149;--sub:#8b949e}body{background:var(--bg);color:var(--text);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}.error-container{text-align:left;max-width:450px;padding:2.5rem;border-radius:12px;border:1px solid #30363d;background:var(--card-bg);box-shadow:0 10px 30px rgba(0,0,0,.6)}h1{color:var(--accent);font-size:1.5rem;font-weight:600;margin:0 0 1.2rem 0}p{line-height:1.6;font-size:1.05rem;margin-bottom:1.5rem}.footer{font-size:.9rem;color:#484f58;font-style:italic;border-top:1px solid #30363d;padding-top:1rem}</style>';

// Handles fatal Error
register_shutdown_function(function() {
	$error = error_get_last();
	if ($error !== null && is_fatal_error($error["type"])) {
		$log_message = sprintf("TurnApps Fatal Error [%d]: %s in %s on line %d", $error["type"], $error["message"], $error["file"], $error["line"]);
		error_log($log_message);
		if (ob_get_length() > 0) {
			ob_clean();
		}
		http_response_code(500);
		echo TURNAPPS_ERROR_CSS;
		echo '<meta charset="utf-8">';
		echo '<meta name="viewport" content="width=device-width">';
		echo '<title>Internal Server Error - TurnApps</title>';
		$title = "Internal Server Error";
		$message = "There's an error.<br>There is critical error on TurnApps systems. please try later.<br>That's all TurnApps know.";
		echo '<div class="error-container"><h1>' . $title . "</h1><p>" . $message . "</p></div>";
	}
});


function turnapps_die($title, $message) {
	echo TURNAPPS_ERROR_CSS;
	echo '<meta charset="utf-8">';
	echo '<meta name="viewport" content="width=device-width">';
	echo '<title>Error - TurnApps</title>';
	die('<div class="error-container"><h1>' . $title . "</h1><p>" . $message . "</p></div>");
}