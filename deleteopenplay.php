<?php
// database credentials
$serverName = "LAPTOP-3S9OQJTN\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

// connect to the database
$connect = sqlsrv_connect($serverName, $connectionOptions);
if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}

$id = (int)$_POST['openplay_id'];

$sql = "DELETE FROM OPENPLAY3_FINALS WHERE openplay_id = '$id'";
$result = sqlsrv_query($connect, $sql);

if ($result) {
    header("Location: manageopenplays.php");
    exit();
} else {
    die(print_r(sqlsrv_errors(), true));
}
?>