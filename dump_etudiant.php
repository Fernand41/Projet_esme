<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=faucon_db;charset=utf8', 'root', '');
foreach ($pdo->query('SELECT id,nom,prenom,password FROM etudiant') as $row) {
    echo $row['id'] . '|' . $row['nom'] . '|' . $row['prenom'] . '|' . $row['password'] . PHP_EOL;
}
