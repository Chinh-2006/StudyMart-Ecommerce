<?php
// Admin uses MySQLi; storefront uses PDO. Both connect to the same database.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli('localhost', 'root', '', 'studymart_db');
$conn->set_charset('utf8mb4');
