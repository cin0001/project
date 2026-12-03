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


$name = $_POST['name'];
$start_time = $_POST['start_time'];
$end_time = $_POST['end_time'];
$lvl = $_POST['lvl'];
$no_of_courts = (int)$_POST['No_of_courts'];

$safeName = str_replace("'", "''", $name);
$safeStart = str_replace("'", "''", $start_time);
$safeEnd = str_replace("'", "''", $end_time);
$safeLvl = str_replace("'", "''", $lvl);


$sql = "INSERT INTO OPENPLAY3_FINALS (
            name,
            start_time,
            end_time,
            lvl,
            No_of_courts
        )
        VALUES (
            '$safeName',
            '$safeStart',
            '$safeEnd',
            '$safeLvl',
            '$no_of_courts'
        )";

$result = sqlsrv_query($connect, $sql);

if ($result) {
    header("Location: manageopenplays.php");
    exit();
} else {
    die(print_r(sqlsrv_errors(), true));
}
?>