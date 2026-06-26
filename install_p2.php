<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'e_data_school';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = file_get_contents('db_phase2.sql');
if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    echo "Fase 2 Database updated successfully";
} else {
    echo "Error updating database: " . $conn->error;
}
$conn->close();
?>
