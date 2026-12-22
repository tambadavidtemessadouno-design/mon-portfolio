<?php

$host = "sql310.infinityfree.com";
$dbname = "if0_42599696_ajevam";
$username = "if0_42599696";
$password = "REMPLACE_PAR_TON_NOUVEAU_MOT_DE_PASSE";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    die("Erreur de connexion à la base de données.");

}

?>
