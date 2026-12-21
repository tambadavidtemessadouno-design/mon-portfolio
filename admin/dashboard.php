<?php

session_start();

if (!isset($_SESSION["user_id"])) {

    header("Location: ../auth/login.php");

    exit;
}

if ($_SESSION["role"] !== "admin") {

    header("Location: ../membre/dashboard.php");

    exit;
}

require_once "../config/database.php";

$nombre_membres = $pdo
    ->query("SELECT COUNT(*) FROM users WHERE role = 'membre'")
    ->fetchColumn();

$nombre_paiements = $pdo
    ->query("SELECT COUNT(*) FROM paiements")
    ->fetchColumn();

$total_paiements = $pdo
    ->query("
        SELECT COALESCE(SUM(montant), 0)
        FROM paiements
        WHERE statut = 'confirme'
    ")
    ->fetchColumn();

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Administration AJEVAM</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body>

<header class="header">

    <div class="logo">
        AJEVAM ADMIN
    </div>

    <nav>

        <a href="dashboard.php">
            📊 Tableau de bord
        </a>

        <a href="membres.php">
            👥 Membres
        </a>

        <a href="cotisations.php">
            💰 Cotisations
        </a>

        <a href="paiements.php">
            💳 Paiements
        </a>

        <a href="rapports.php">
            📈 Rapports
        </a>

        <a href="../auth/logout.php">
            Déconnexion
        </a>

    </nav>

</header>


<div class="hero">

    <h1>
        Tableau de bord administrateur
    </h1>

    <div class="buttons">

        <a href="membres.php" class="btn" style="text-decoration:none;">
            Membres :
            <?= $nombre_membres ?>
        </a>

        <a href="paiements.php" class="btn secondary" style="text-decoration:none;">
            Paiements :
            <?= $nombre_paiements ?>
        </a>

        <a href="rapports.php" class="btn" style="text-decoration:none;">
            Total confirmé :
            <?= number_format($total_paiements, 2, ',', ' ') ?> DH
        </a>

    </div>

</div>

</body>
</html>