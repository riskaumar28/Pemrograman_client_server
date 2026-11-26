<?php

function telegramKirimPesan($chatId, $pesan) {
    if (!function_exists("curl_init")) {
        error_log("Telegram message failed: PHP cURL extension is unavailable.");
        return false;
    }

    $url = "https://api.telegram.org/bot"
         . TELEGRAM_BOT_TOKEN
         . "/sendMessage";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            "chat_id" => (string) $chatId,
            "text" => $pesan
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
        error_log(
            "Telegram message transport failed: "
            . ($curlError !== "" ? $curlError : "Unknown cURL error.")
        );
        return false;
    }

    $result = json_decode($response, true);

    if ($statusCode < 200 || $statusCode >= 300 || !($result["ok"] ?? false)) {
        $description = is_array($result)
            ? ($result["description"] ?? "Telegram API returned an unsuccessful response.")
            : "Telegram API returned an invalid response.";

        error_log("Telegram message rejected: " . $description);
        return false;
    }

    return true;
}

?>
