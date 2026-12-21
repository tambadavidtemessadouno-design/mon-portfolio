<?php

$host = "sql310.infinityfree.com";
$dbname = "if0_42599696_ajevam";
$username = "if0_42599696";
$password = "Tolno20210lengo";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {

    die("Erreur de connexion à la base de données : " . $e->getMessage());

}
?