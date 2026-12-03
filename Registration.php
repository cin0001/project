<?php
$serverName="LAPTOP-3S9OQJTN\SQLEXPRESS";
$connectionOptions=[
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
 ];

$connect=sqlsrv_connect($serverName,$connectionOptions);
if($connect==false)
    die(print_r(sqlsrv_errors(),true));
else {
    header("Location:openplays.php");
}