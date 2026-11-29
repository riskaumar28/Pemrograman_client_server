<?php
session_start();

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "error" => "Silakan login kembali."]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    header("Allow: POST");
    echo json_encode(["ok" => false, "error" => "Metode permintaan tidak diizinkan."]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$csrfToken = is_array($input) ? ($input["csrf_token"] ?? "") : "";

if (!is_string($csrfToken)
    || !isset($_SESSION["csrf_token"])
    || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "Sesi tidak valid. Muat ulang halaman."]);
    exit;
}

$rawMessage = is_array($input) ? ($input["message"] ?? "") : "";

if (!is_string($rawMessage)) {
    http_response_code(422);
    echo json_encode([
        "ok" => false,
        "error" => "Pesan wajib diisi dan maksimal 2.000 karakter."
    ]);
    exit;
}

$message = trim($rawMessage);

if ($message === "" || !preg_match("//u", $message) || strlen($message) > 8000) {
    http_response_code(422);
    echo json_encode([
        "ok" => false,
        "error" => "Pesan wajib diisi dan maksimal 2.000 karakter."
    ]);
    exit;
}

$characterCount = preg_match_all("/./us", $message, $characters);

if ($characterCount === false || $characterCount > 2000) {
    http_response_code(422);
    echo json_encode([
        "ok" => false,
        "error" => "Pesan maksimal 2.000 karakter."
    ]);
    exit;
}

define("STUDYMATE_ACCESS", true);
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/assistant.php";

try {
    $reply = aiBuatBalasan($koneksi, (int) $_SESSION["user_id"], $message);
    echo json_encode(
        ["ok" => true, "reply" => $reply],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
} catch (AIConfigurationException $e) {
    http_response_code(503);
    echo json_encode(["ok" => false, "error" => $e->getMessage()]);
} catch (AIServiceException $e) {
    http_response_code(502);
    echo json_encode(["ok" => false, "error" => $e->getMessage()]);
} catch (Throwable $e) {
    error_log("StudyMate web chatbot failed: " . $e->getMessage());
    http_response_code(502);
    echo json_encode([
        "ok" => false,
        "error" => "Chatbot tidak dapat memproses pesan saat ini."
    ]);
} finally {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        mysqli_close($koneksi);
    }
}

?>
