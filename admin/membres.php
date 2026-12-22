<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| PROTECTION DE LA PAGE
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: ../Auth/login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../membre/dashboard.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| FONCTION DE SECURISATION
|--------------------------------------------------------------------------
*/

function securiser($valeur) {
    return htmlspecialchars(
        (string)($valeur ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

/*
|--------------------------------------------------------------------------
| RECUPERATION DES MEMBRES
|--------------------------------------------------------------------------
*/

try {

    $sql = "
        SELECT
            u.id,
            u.nom,
            u.prenom,
            u.email,
            u.telephone,
            u.created_at,

            COALESCE(p.nombre_paiements, 0)
                AS nombre_paiements,

            COALESCE(p.total_paye, 0)
                AS total_paye

        FROM users u

        LEFT JOIN (
            SELECT
                membre_id,
                COUNT(id) AS nombre_paiements,

                SUM(
                    CASE
                        WHEN statut = 'confirme'
                        THEN montant
                        ELSE 0
                    END
                ) AS total_paye

            FROM paiements

            GROUP BY membre_id

        ) p ON p.membre_id = u.id

        WHERE u.role = 'membre'

        ORDER BY u.created_at DESC
    ";

    $stmt = $pdo->query($sql);

    $membres = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_membres = count($membres);

} catch (PDOException $e) {

    die("Erreur de récupération des membres : "
        . securiser($e->getMessage()));
}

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
            color: #ffc107;
        }

        .container {
            width: 92%;
            max-width: 1200px;
            margin: 40px auto;
        }

        .titre h2 {
            color: #174477;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .badge-count {
            background: #174477;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: bold;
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
            gap: 15px;
            margin-bottom: 20px;
        }

        #recherche {
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
            width: 280px;
            max-width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 14px 10px;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #eef4fa;
            color: #174477;
            font-size: 13px;
        }

        tr:hover {
            background: #f8fbff;
        }

        .montant {
            color: #198754;
            font-weight: bold;
        }

        .vide {
            text-align: center;
            padding: 50px 20px;
            color: #888;
        }

        .retour {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 18px;
            background: #174477;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        @media (max-width: 600px) {

            .header {
                padding: 20px;
            }

            .header nav {
                flex-direction: column;
                gap: 12px;
                margin-top: 20px;
            }

            .container {
                width: 95%;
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

        <a href="../Auth/logout.php">
            🚪 Déconnexion
        </a>

    </nav>

</header>


<div class="container">

    <div class="titre">

        <h2>👥 Gestion des membres</h2>

        <p>
            Administration des membres de l'association AJEVAM.
        </p>

    </div>


    <div class="stat-card">

        <h3>Nombre total de membres</h3>

        <span class="badge-count">

            <?= $total_membres ?>

        </span>

    </div>


    <div class="table-card">

        <div class="table-header">

            <h3>Liste des membres</h3>

            <input
                type="text"
                id="recherche"
                placeholder="🔎 Rechercher un membre..."
            >

        </div>


        <?php if ($total_membres > 0): ?>

            <table id="tableMembres">

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Nom complet</th>

                        <th>Email</th>

                        <th>Téléphone</th>

                        <th>Date d'inscription</th>

                        <th>Paiements</th>

                        <th>Total payé</th>

                    </tr>

                </thead>


                <tbody>

                <?php foreach ($membres as $m): ?>

                    <tr>

                        <td>
                            <?= (int)$m["id"] ?>
                        </td>

                        <td>
                            <?= securiser(
                                $m["prenom"] . " " . $m["nom"]
                            ) ?>
                        </td>

                        <td>
                            <?= securiser($m["email"]) ?>
                        </td>

                        <td>
                            <?= securiser(
                                $m["telephone"] ?: "-"
                            ) ?>
                        </td>

                        <td>

                            <?= !empty($m["created_at"])
                                ? date(
                                    "d/m/Y",
                                    strtotime($m["created_at"])
                                )
                                : "-"
                            ?>

                        </td>

                        <td>
                            <?= (int)$m["nombre_paiements"] ?>
                        </td>

                        <td class="montant">

                            <?= number_format(
                                (float)$m["total_paye"],
                                2,
                                ",",
                                " "
                            ) ?> DH

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>


        <?php else: ?>

            <div class="vide">

                <div style="font-size:50px;">
                    👥
                </div>

                <h3>Aucun membre inscrit</h3>

                <p>
                    Les membres inscrits apparaîtront ici.
                </p>

            </div>

        <?php endif; ?>

    </div>


    <a href="dashboard.php" class="retour">
        ← Retour au tableau de bord
    </a>

</div>


<script>

const recherche = document.getElementById("recherche");

recherche.addEventListener("input", function () {

    const texte = this.value.toLowerCase();

    const lignes = document.querySelectorAll(
        "#tableMembres tbody tr"
    );

    lignes.forEach(function (ligne) {

        const contenu = ligne.textContent.toLowerCase();

        ligne.style.display =
            contenu.includes(texte) ? "" : "none";

    });

});

</script>

</body>
</html>
