<?php
require_once __DIR__ . '/../../config/settings.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $username, $password, $dbname, $port);
$conn->set_charset($charset);
