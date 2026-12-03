<?php

$serverName = "LAPTOP-3S9OQJTN\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];


$connect = sqlsrv_connect($serverName, $connectionOptions);
if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}

$id = (int)$_POST['openplay_id'];
$name = $_POST['name'];
$start = $_POST['start_time'];
$end = $_POST['end_time'];
$lvl = $_POST['lvl'];
$courts = (int)$_POST['No_of_courts'];


$safeName = str_replace("'", "''", $name);
$safeStart = str_replace("'", "''", $start);
$safeEnd = str_replace("'", "''", $end);
$safeLvl = str_replace("'", "''", $lvl);

$sql = "UPDATE OPENPLAY3_FINALS
        SET name = '$safeName',
            start_time = '$safeStart',
            end_time = '$safeEnd',
            lvl = '$safeLvl',
            No_of_courts = '$courts'
        WHERE openplay_id = '$id'";

$result = sqlsrv_query($connect, $sql);

if ($result) {
    header("Location: manageopenplays.php");
    exit();
} else {
    die(print_r(sqlsrv_errors(), true));
}
?>