<?php
$host = 'localhost';         
$db   = 'narpavihoney';    
$user = 'root';              
$pass = 'Karthick@2003';                  

$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
