```php
<?php

session_start();

// Vérification de la connexion
if (!isset($_SESSION["user_id"])) {
    header("Location: ../Auth/login.php");
    exit;
}

// Vérification du rôle
if ($_SESSION["role"] !== "admin") {
    header("Location: ../membre/dashboard.php");
    exit;
}

require_once "../config/database.php";

try {

    // Nombre de membres
    $nombre_membres = $pdo->query("
        SELECT COUNT(*)
        FROM users
        WHERE role = 'membre'
    ")->fetchColumn();

    // Nombre de paiements
    $nombre_paiements = $pdo->query("
        SELECT COUNT(*)
        FROM paiements
    ")->fetchColumn();

    // Total des paiements confirmés
    $total_paiements = $pdo->query("
        SELECT COALESCE(SUM(montant), 0)
        FROM paiements
        WHERE statut = 'confirme'
    ")->fetchColumn();

    // Nombre de paiements en attente
    $paiements_attente = $pdo->query("
        SELECT COUNT(*)
        FROM paiements
        WHERE statut = 'en_attente'
    ")->fetchColumn();

} catch (PDOException $e) {

    die("Erreur lors du chargement des statistiques.");

}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tableau de bord | AJEVAM</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body {
            margin: 0;
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .header {
            background: #123b64;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo {
            font-size: 23px;
            font-weight: bold;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        nav a {
            color: white;
            text-decoration: none;
            padding: 10px;
        }

        nav a:hover {
            background: #245982;
            border-radius: 5px;
        }

        .container {
            padding: 35px;
        }

        .container h1 {
            color: #123b64;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .card h3 {
            color: #555;
        }

        .card h2 {
            color: #123b64;
            font-size: 30px;
        }

        .card a {
            display: inline-block;
            margin-top: 10px;
            color: #1673c5;
            text-decoration: none;
        }

        .welcome {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 25px;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #777;
        }

        @media(max-width: 600px) {

            .header {
                flex-direction: column;
                gap: 15px;
            }

            .container {
                padding: 15px;
            }

        }

    </style>

</head>

<body>

<header class="header">

    <div class="logo">
        AJEVAM | ADMINISTRATION
    </div>

    <nav>

        <a href="dashboard.php">Tableau de bord</a>

        <a href="membres.php">Membres</a>

        <a href="cotisations.php">Cotisations</a>

        <a href="paiements.php">Paiements</a>

        <a href="rapports.php">Rapports</a>

        <a href="../Auth/logout.php">Déconnexion</a>

    </nav>

</header>

<main class="container">

    <h1>Tableau de bord administrateur</h1>

    <p>
        Bienvenue,
        <?= htmlspecialchars($_SESSION["prenom"] ?? "Administrateur") ?>
        !
    </p>

    <div class="cards">

        <div class="card">

            <h3>Nombre de membres</h3>

            <h2><?= (int)$nombre_membres ?></h2>

            <a href="membres.php">Voir les membres →</a>

        </div>

        <div class="card">

            <h3>Nombre de paiements</h3>

            <h2><?= (int)$nombre_paiements ?></h2>

            <a href="paiements.php">Voir les paiements →</a>

        </div>

        <div class="card">

            <h3>Total confirmé</h3>

            <h2>
                <?= number_format((float)$total_paiements, 2, ',', ' ') ?>
                DH
            </h2>

            <a href="rapports.php">Voir les rapports →</a>

        </div>

        <div class="card">

            <h3>Paiements en attente</h3>

            <h2><?= (int)$paiements_attente ?></h2>

            <a href="paiements.php">Vérifier →</a>

        </div>

    </div>

    <div class="welcome">

        <h2>Gestion de l'association AJEVAM</h2>

        <p>
            Depuis cet espace, vous pouvez gérer les membres,
            suivre les cotisations, contrôler les paiements
            et consulter les rapports financiers de l'association.
        </p>

    </div>

</main>

<footer>

    © 2026 AJEVAM - Tous droits réservés.

</footer>

</body>

</html>
```
