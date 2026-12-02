
<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "event_rental_db";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Database connected successfully!";
$result = $conn->query("SELECT * FROM customers");

if ($result) {
    echo "Customers table is working!";
} else {
    echo "Error: " . $conn->error;
}
?>
