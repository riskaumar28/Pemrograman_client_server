<?php

function telegramApiRequest($method, array $parameters = [], $timeout = 20)
{
    if (!function_exists("curl_init")) {
        throw new RuntimeException("Ekstensi PHP cURL diperlukan untuk Telegram.");
    }

    $url = "https://api.telegram.org/bot"
         . TELEGRAM_BOT_TOKEN
         . "/" . $method;

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($parameters),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout
    ]);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException(
            "Koneksi ke Telegram gagal: "
            . ($curlError !== "" ? $curlError : "kesalahan jaringan tidak diketahui")
        );
    }

    $result = json_decode($response, true);

    if ($statusCode < 200 || $statusCode >= 300
        || !is_array($result) || !($result["ok"] ?? false)) {
        $description = is_array($result)
            ? ($result["description"] ?? "Telegram API menolak permintaan.")
            : "Telegram API mengirim respons yang tidak valid.";

        throw new RuntimeException(
            "Permintaan Telegram " . $method . " gagal (HTTP "
            . $statusCode . "): " . $description
        );
    }

    return $result["result"] ?? null;
}

function telegramKirimPesan($chatId, $pesan)
{
    try {
        telegramApiRequest(
            "sendMessage",
            [
                "chat_id" => (string) $chatId,
                "text" => $pesan
            ],
            20
        );

        return true;
    } catch (RuntimeException $e) {
        error_log("Telegram message failed: " . $e->getMessage());
        return false;
    }
}

?>
