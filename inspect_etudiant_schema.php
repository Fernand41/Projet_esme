<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=faucon_db;charset=utf8', 'root', '');
$stmt = $pdo->query('SHOW CREATE TABLE etudiant');
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo $row['Create Table'];
