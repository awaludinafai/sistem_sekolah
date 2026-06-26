<?php
$conn = new mysqli('localhost', 'root', '', 'e_data_school');
$sql = file_get_contents('db_phase5.sql');
$conn->multi_query($sql);
while ($conn->next_result()) {;}
echo "Fase 5 OK";
