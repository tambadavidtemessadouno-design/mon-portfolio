<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| Vérification de connexion + rôle admin
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["role"] !== "admin") {
    header("Location: ../membre/dashboard.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Liste des membres avec leurs statistiques de paiement
|--------------------------------------------------------------------------
*/

$membres = $pdo->query("
    SELECT
        u.id,
        u.nom,
        u.prenom,
        u.email,
        u.telephone,
        u.created_at,
        COUNT(p.id) AS nombre_paiements,
        COALESCE(SUM(CASE WHEN p.statut = 'confirme' THEN p.montant ELSE 0 END), 0) AS total_paye
    FROM users u
    LEFT JOIN paiements p ON p.membre_id = u.id
    WHERE u.role = 'membre'
    GROUP BY u.id, u.nom, u.prenom, u.email, u.telephone, u.created_at
    ORDER BY u.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$total_membres = count($membres);

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Gestion des membres - AJEVAM</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #333;
        }

        .header {
            background: #174477;
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header h1 {
            margin: 0;
        }

        .header nav {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .header a {
            color: white;
            text-decoration: none;
        }

        .header a:hover {
            text-decoration: underline;
        }

        .container {
            width: 92%;
            max-width: 1100px;
            margin: 40px auto;
        }

        .titre h2 {
            color: #174477;
            margin-bottom: 5px;
        }

        .titre p {
            color: #666;
            margin-top: 0;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 25px;
            margin-top: 25px;
            overflow-x: auto;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }

        #recherche {
            padding: 10px 14px;
            border: 1px solid #ccc;
            border-radius: 7px;
            width: 260px;
            max-width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
            white-space: nowrap;
        }

        th {
            color: #174477;
            font-size: 14px;
            text-transform: uppercase;
        }

        .badge-count {
            background: #eef5ff;
            color: #174477;
            padding: 3px 10px;
            border-radius: 12px;
            font-weight: bold;
        }

        .vide {
            text-align: center;
            padding: 50px 20px;
            color: #888;
        }

        @media (max-width: 600px) {

            .header {
                padding: 20px;
            }

            .header nav {
                flex-direction: column;
                gap: 10px;
                margin-top: 15px;
            }

            #recherche {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<header class="header">

    <h1>AJEVAM</h1>

    <nav>

        <a href="dashboard.php">📊 Tableau de bord</a>
        <a href="membres.php">👥 Membres</a>
        <a href="cotisations.php">💰 Cotisations</a>
        <a href="rapports.php">📈 Rapports</a>
        <a href="../auth/logout.php">🚪 Déconnexion</a>

    </nav>

</header>

<div class="container">

    <div class="titre">
        <h2>👥 Gestion des membres</h2>
        <p>
            <span class="badge-count"><?= $total_membres ?></span>
            membre(s) inscrit(s) sur la plateforme AJEVAM.
        </p>
    </div>

    <div class="table-card">

        <div class="table-header">
            <h3>Liste des membres</h3>
            <input type="text" id="recherche" placeholder="🔎 Rechercher un membre...">
        </div>

        <?php if (count($membres) > 0): ?>

            <table id="tableMembres">

                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Inscrit le</th>
                        <th>Paiements</th>
                        <th>Total payé</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($membres as $m): ?>

                    <tr>
                        <td><?= htmlspecialchars($m["prenom"] . " " . $m["nom"]) ?></td>
                        <td><?= htmlspecialchars($m["email"]) ?></td>
                        <td><?= htmlspecialchars($m["telephone"] ?: "-") ?></td>
                        <td><?= date("d/m/Y", strtotime($m["created_at"])) ?></td>
                        <td><?= (int)$m["nombre_paiements"] ?></td>
                        <td><strong><?= number_format((float)$m["total_paye"], 2, ",", " ") ?> DH</strong></td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="vide">
                <div style="font-size:50px;">👥</div>
                <h3>Aucun membre</h3>
                <p>Aucun membre ne s'est encore inscrit.</p>
            </div>

        <?php endif; ?>

    </div>

</div>

<script>

const recherche = document.getElementById("recherche");

recherche.addEventListener("keyup", function () {

    const texte = this.value.toLowerCase();
    const lignes = document.querySelectorAll("#tableMembres tbody tr");

    lignes.forEach(function (ligne) {
        const contenu = ligne.textContent.toLowerCase();
        ligne.style.display = contenu.includes(texte) ? "" : "none";
    });

});

</script>

</body>
</html>
