<?php
session_start();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AJEVAM - Cotisations</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<header class="header">

    <div class="logo">
        AJEVAM
    </div>

    <nav>
        <a href="index.php">Accueil</a>
        <a href="auth/inscription.php">Inscription</a>
        <a href="auth/login.php">Connexion</a>
    </nav>

</header>


<main class="hero">

    <h1>Plateforme de paiement des cotisations AJEVAM</h1>

    <p>
        Gérez votre adhésion et vos cotisations
        facilement et en toute sécurité.
    </p>

    <div class="buttons">

        <a href="auth/inscription.php" class="btn">
            Devenir membre
        </a>

        <a href="auth/login.php" class="btn secondary">
            Se connecter
        </a>

    </div>

</main>

</body>
</html>