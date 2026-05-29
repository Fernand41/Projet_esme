<?php
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "faucon_db"; 

try {
    $db = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
   // echo "connexion réussie";
} catch(PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>
