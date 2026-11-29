<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit("Not found.");
}

define("STUDYMATE_ACCESS", true);
require_once __DIR__ . "/../config/telegram.php";

if (!function_exists("curl_init")) {
    fwrite(STDERR, "PHP cURL extension is required to configure the webhook." . PHP_EOL);
    exit(1);
}

$baseUrl = rtrim(getenv("APP_BASE_URL") ?: "", "/");
$urlParts = parse_url($baseUrl);

if (
    $baseUrl === ""
    || !is_array($urlParts)
    || ($urlParts["scheme"] ?? "") !== "https"
    || empty($urlParts["host"])
    || isset($urlParts["user"])
    || isset($urlParts["pass"])
    || isset($urlParts["query"])
    || isset($urlParts["fragment"])
) {
    fwrite(
        STDERR,
        "Set APP_BASE_URL to the public HTTPS URL of the StudyMate web service." . PHP_EOL
    );
    exit(1);
}

$webhookUrl = $baseUrl . "/telegram/webhook.php";
$apiUrl = "https://api.telegram.org/bot"
        . TELEGRAM_BOT_TOKEN
        . "/setWebhook";

$ch = curl_init($apiUrl);

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        "url" => $webhookUrl,
        "secret_token" => TELEGRAM_WEBHOOK_SECRET,
        "allowed_updates" => json_encode(["message"])
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
    fwrite(
        STDERR,
        "Could not contact Telegram API: "
        . ($curlError !== "" ? $curlError : "Unknown cURL error.")
        . PHP_EOL
    );
    exit(1);
}

$result = json_decode($response, true);

if ($statusCode < 200 || $statusCode >= 300 || !($result["ok"] ?? false)) {
    $description = is_array($result)
        ? ($result["description"] ?? "Telegram API returned an unsuccessful response.")
        : "Telegram API returned an invalid response.";

    fwrite(STDERR, "Telegram rejected the webhook: " . $description . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Telegram webhook configured: " . $webhookUrl . PHP_EOL);

?>
