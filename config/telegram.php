<?php

if (!defined("STUDYMATE_ACCESS")) {
    http_response_code(403);
    exit("Akses ditolak.");
}

$botToken = getenv("TELEGRAM_BOT_TOKEN") ?: "";
$webhookSecret = getenv("TELEGRAM_WEBHOOK_SECRET") ?: "";
$botUsername = getenv("TELEGRAM_BOT_USERNAME") ?: "";

$environmentConfig = [$botToken, $botUsername, $webhookSecret];
$environmentConfigReady = true;

foreach ($environmentConfig as $value) {
    if ($value === "" || strpos($value, "REPLACE_WITH_") === 0) {
        $environmentConfigReady = false;
        break;
    }
}

$localConfig = __DIR__ . "/telegram.local.php";

if (!$environmentConfigReady && is_file($localConfig)) {
    require_once $localConfig;
    $botToken = defined("TELEGRAM_BOT_TOKEN") ? TELEGRAM_BOT_TOKEN : "";
    $webhookSecret = defined("TELEGRAM_WEBHOOK_SECRET")
        ? TELEGRAM_WEBHOOK_SECRET
        : "";
    $botUsername = defined("TELEGRAM_BOT_USERNAME")
        ? TELEGRAM_BOT_USERNAME
        : "";
} else {
    if (strpos($botToken, "REPLACE_WITH_") === 0) {
        $botToken = "";
    }

    if (strpos($botUsername, "REPLACE_WITH_") === 0) {
        $botUsername = "";
    }

    if (strpos($webhookSecret, "REPLACE_WITH_") === 0) {
        $webhookSecret = "";
    }
}

if ($botToken === "" || $webhookSecret === "") {
    throw new RuntimeException(
        "Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET in the environment "
        . "or configure config/telegram.local.php."
    );
}

if (!defined("TELEGRAM_BOT_TOKEN")) {
    define("TELEGRAM_BOT_TOKEN", $botToken);
}

if (!defined("TELEGRAM_BOT_USERNAME")) {
    define("TELEGRAM_BOT_USERNAME", $botUsername);
}

if (!defined("TELEGRAM_WEBHOOK_SECRET")) {
    define("TELEGRAM_WEBHOOK_SECRET", $webhookSecret);
}

?>
