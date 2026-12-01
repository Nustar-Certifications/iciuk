<?php
require_once __DIR__ . '/env.php';

$hostname = env('DB_HOST', 'localhost');
$username = env('DB_USER', 'root');
$dbname   = env('DB_NAME', 'iciuk_db');
$password = env('DB_PASSWORD', '');

$con = mysqli_connect($hostname, $username, $password, $dbname);
// Check connection
if (mysqli_connect_errno())
  {
  echo "Failed to connect to MySQL: " . mysqli_connect_error();
  exit();
  }
  //$mysqli=new $con;
?>