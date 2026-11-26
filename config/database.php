
<?php

$mysqlEnvironment = [
    "host" => getenv("MYSQLHOST"),
    "port" => getenv("MYSQLPORT"),
    "user" => getenv("MYSQLUSER"),
    "password" => getenv("MYSQLPASSWORD"),
    "database" => getenv("MYSQLDATABASE"),
];

$hasMysqlEnvironment = false;
foreach ($mysqlEnvironment as $value) {
    if ($value !== false && $value !== "") {
        $hasMysqlEnvironment = true;
        break;
    }
}

if ($hasMysqlEnvironment) {
    foreach ($mysqlEnvironment as $name => $value) {
        if ($value === false || ($name !== "password" && $value === "")) {
            throw new RuntimeException(
                "Konfigurasi database tidak lengkap: variabel MYSQL"
                . strtoupper($name)
                . " belum diatur."
            );
        }
    }

    $host = $mysqlEnvironment["host"];
    $user = $mysqlEnvironment["user"];
    $password = $mysqlEnvironment["password"];
    $database = $mysqlEnvironment["database"];
    $port = filter_var($mysqlEnvironment["port"], FILTER_VALIDATE_INT);

    if ($port === false || $port < 1 || $port > 65535) {
        throw new RuntimeException("Variabel MYSQLPORT tidak valid.");
    }
} else {
    $host = "localhost";
    $user = "root";
    $password = "";
    $database = "studymate";
    $port = 3306;
}

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_connect(
    $host,
    $user,
    $password,
    $database,
    $port
);

if (!$koneksi) {
    error_log("StudyMate database connection failed: " . mysqli_connect_error());
    http_response_code(500);
    die("Koneksi database gagal. Periksa konfigurasi database.");
}

mysqli_set_charset($koneksi, "utf8mb4");

?>
