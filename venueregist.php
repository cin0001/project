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

$email=$_POST['email'];
$pass=$_POST['pass'];
$uname=$_POST['name'];



$sql="INSERT INTO REGIS_FINALS(email,password,name,role)
      VALUES('$email','$pass','$uname','2')";

$result=sqlsrv_query($connect,$sql);