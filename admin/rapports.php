<?php

session_start();

require_once "../config/database.php";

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
| Statistiques globales
|--------------------------------------------------------------------------
*/

$total_confirme = $pdo->query("
    SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE statut = 'confirme'
")->fetchColumn();

$total_attente = $pdo->query("
    SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE statut = 'en_attente'
")->fetchColumn();

$nb_confirme = $pdo->query("
    SELECT COUNT(*) FROM paiements WHERE statut = 'confirme'
")->fetchColumn();

$nb_refuse = $pdo->query("
    SELECT COUNT(*) FROM paiements WHERE statut = 'refuse'
")->fetchColumn();

/*
|--------------------------------------------------------------------------
| Répartition par type de cotisation (paiements confirmés uniquement)
|--------------------------------------------------------------------------
*/

$parType = $pdo->query("
    SELECT c.type_cotisation, COUNT(p.id) AS nombre, COALESCE(SUM(p.montant),0) AS total
    FROM cotisations c
    LEFT JOIN paiements p ON p.cotisation_id = c.id AND p.statut = 'confirme'
    GROUP BY c.id, c.type_cotisation
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Répartition par mode de paiement (paiements confirmés uniquement)
|--------------------------------------------------------------------------
*/

$parMode = $pdo->query("
    SELECT mode_paiement, COUNT(*) AS nombre, COALESCE(SUM(montant),0) AS total
    FROM paiements
    WHERE statut = 'confirme'
    GROUP BY mode_paiement
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Total collecté par mois (12 derniers mois, paiements confirmés)
|--------------------------------------------------------------------------
*/

$parMois = $pdo->query("
    SELECT
        DATE_FORMAT(date_paiement, '%Y-%m') AS mois,
        COALESCE(SUM(montant), 0) AS total
    FROM paiements
    WHERE statut = 'confirme'
      AND date_paiement >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY mois
    ORDER BY mois ASC
")->fetchAll(PDO::FETCH_ASSOC);

$maxMois = 0;
foreach ($parMois as $m) {
    $maxMois = max($maxMois, (float)$m["total"]);
}

$labelsMode = [
    "especes" => "💵 Espèces",
    "virement" => "🏦 Virement",
    "en_ligne" => "💳 En ligne",
];

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Rapports - AJEVAM</title>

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

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 25px;
        }

        .stat {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .stat .icone {
            font-size: 28px;
        }

        .stat .nombre {
            font-size: 24px;
            font-weight: bold;
            color: #174477;
            margin: 8px 0 4px;
        }

        .stat .texte {
            color: #666;
            font-size: 13px;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 25px;
            margin-top: 25px;
        }

        .card h3 {
            color: #174477;
            margin-top: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            text-align: left;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        th {
            color: #174477;
            font-size: 13px;
            text-transform: uppercase;
        }

        .barre-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 10px 0;
        }

        .barre-label {
            width: 90px;
            font-size: 13px;
            color: #555;
        }

        .barre-piste {
            flex: 1;
            background: #eef2f7;
            border-radius: 6px;
            height: 22px;
            overflow: hidden;
        }

        .barre-remplie {
            background: #198754;
            height: 100%;
            border-radius: 6px;
        }

        .barre-valeur {
            width: 110px;
            text-align: right;
            font-size: 13px;
            font-weight: bold;
            color: #174477;
        }

        @media (max-width: 700px) {

            .stats {
                grid-template-columns: 1fr 1fr;
            }

            .header {
                padding: 20px;
            }

            .header nav {
                flex-direction: column;
                gap: 10px;
                margin-top: 15px;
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
        <h2>📈 Rapports et statistiques</h2>
        <p>Vue d'ensemble des cotisations collectées par l'AJEVAM.</p>
    </div>

    <div class="stats">

        <div class="stat">
            <div class="icone">✅</div>
            <div class="nombre"><?= number_format((float)$total_confirme, 0, ",", " ") ?> DH</div>
            <div class="texte">Total confirmé</div>
        </div>

        <div class="stat">
            <div class="icone">⏳</div>
            <div class="nombre"><?= number_format((float)$total_attente, 0, ",", " ") ?> DH</div>
            <div class="texte">En attente</div>
        </div>

        <div class="stat">
            <div class="icone">📄</div>
            <div class="nombre"><?= (int)$nb_confirme ?></div>
            <div class="texte">Paiements confirmés</div>
        </div>

        <div class="stat">
            <div class="icone">❌</div>
            <div class="nombre"><?= (int)$nb_refuse ?></div>
            <div class="texte">Paiements refusés</div>
        </div>

    </div>

    <div class="card">
        <h3>💰 Par type de cotisation</h3>
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Nombre de paiements</th>
                    <th>Total collecté</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($parType as $t): ?>
                    <tr>
                        <td><?= $t["type_cotisation"] === "mensuelle" ? "🟢 Mensuelle" : "🔵 Annuelle" ?></td>
                        <td><?= (int)$t["nombre"] ?></td>
                        <td><strong><?= number_format((float)$t["total"], 2, ",", " ") ?> DH</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>💳 Par mode de paiement</h3>
        <table>
            <thead>
                <tr>
                    <th>Mode</th>
                    <th>Nombre</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($parMode) === 0): ?>
                    <tr><td colspan="3">Aucune donnée pour le moment.</td></tr>
                <?php endif; ?>
                <?php foreach ($parMode as $m): ?>
                    <tr>
                        <td><?= $labelsMode[$m["mode_paiement"]] ?? htmlspecialchars($m["mode_paiement"]) ?></td>
                        <td><?= (int)$m["nombre"] ?></td>
                        <td><strong><?= number_format((float)$m["total"], 2, ",", " ") ?> DH</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>📅 Évolution mensuelle (12 derniers mois)</h3>

        <?php if (count($parMois) === 0): ?>
            <p>Aucun paiement confirmé sur cette période.</p>
        <?php endif; ?>

        <?php foreach ($parMois as $m): ?>
            <?php $pourcentage = $maxMois > 0 ? round(((float)$m["total"] / $maxMois) * 100) : 0; ?>
            <div class="barre-wrap">
                <div class="barre-label"><?= htmlspecialchars($m["mois"]) ?></div>
                <div class="barre-piste">
                    <div class="barre-remplie" style="width: <?= $pourcentage ?>%;"></div>
                </div>
                <div class="barre-valeur"><?= number_format((float)$m["total"], 0, ",", " ") ?> DH</div>
            </div>
        <?php endforeach; ?>

    </div>

</div>

</body>
</html>
