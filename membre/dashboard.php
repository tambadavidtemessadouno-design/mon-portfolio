<?php

session_start();

if (!isset($_SESSION["user_id"])) {

    header("Location: ../auth/login.php");

    exit;
}

if ($_SESSION["role"] !== "membre") {

    header("Location: ../admin/dashboard.php");

    exit;
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Espace membre - AJEVAM</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body>

<header class="header">

    <div class="logo">
        AJEVAM
    </div>

    <nav>

        <a href="dashboard.php">
            Tableau de bord
        </a>

        <a href="../auth/logout.php">
            Déconnexion
        </a>

    </nav>

</header>


<div class="hero">

    <h1>
        Bienvenue
        <?= htmlspecialchars($_SESSION["prenom"]) ?>
        <?= htmlspecialchars($_SESSION["nom"]) ?>
    </h1>

    <p>
        Bienvenue dans votre espace membre AJEVAM.
    </p>

    <div class="buttons">

        <a href="cotisation.php" class="btn">
    💰 Ma cotisation
    </a>

    <a href="paiements.php" class="btn secondary">
    📋 Mes paiements
    </a>

    <a href="profil.php" class="btn secondary">
    👤 Mon profil
    </a>

    </div>

</div>

</body>
</html>