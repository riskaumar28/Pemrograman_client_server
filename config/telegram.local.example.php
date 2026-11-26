<?php

// Copy this file to telegram.local.php and replace the placeholders.
if (!defined("STUDYMATE_ACCESS")) {
    http_response_code(403);
    exit("Akses ditolak.");
}

define("TELEGRAM_BOT_TOKEN", "REPLACE_WITH_BOT_TOKEN");
define("TELEGRAM_BOT_USERNAME", "REPLACE_WITH_BOT_USERNAME");
define("TELEGRAM_WEBHOOK_SECRET", "REPLACE_WITH_RANDOM_WEBHOOK_SECRET");

?>
