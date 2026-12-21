<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.montant,
        p.mode_paiement,
        p.reference,
        p.statut,
        p.date_paiement,
        c.type_cotisation
    FROM paiements p
    INNER JOIN cotisations c ON p.cotisation_id = c.id
    WHERE p.membre_id = ?
    ORDER BY p.date_paiement DESC
");

$stmt->execute([$user_id]);

$paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$modes = [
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

    <title>Mes paiements - AJEVAM</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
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
            max-width: 1000px;
            margin: 50px auto;
        }

        h2 {
            color: #174477;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 25px;
            margin-top: 20px;
            overflow-x: auto;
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
            font-size: 13px;
            text-transform: uppercase;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
        }

        .attente {
            background: #fff3cd;
            color: #664d03;
        }

        .confirme {
            background: #d1e7dd;
            color: #0f5132;
        }

        .refuse {
            background: #f8d7da;
            color: #842029;
        }

        .vide {
            text-align: center;
            padding: 50px 20px;
            color: #888;
        }

        a.recu {
            color: #174477;
            font-weight: bold;
            text-decoration: none;
        }

        a.recu:hover {
            text-decoration: underline;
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

        }

    </style>

</head>

<body>

<header class="header">

    <h1>AJEVAM</h1>

    <nav>

        <a href="dashboard.php">Tableau de bord</a>
        <a href="paiements.php">Mes paiements</a>
        <a href="../auth/logout.php">Déconnexion</a>

    </nav>

</header>

<div class="container">

    <h2>📋 Mes paiements</h2>

    <div class="card">

        <?php if (count($paiements) > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Référence</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Reçu</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($paiements as $p): ?>

                    <tr>
                        <td><?= $p["type_cotisation"] === "mensuelle" ? "🟢 Mensuelle" : "🔵 Annuelle" ?></td>
                        <td><strong><?= number_format((float)$p["montant"], 2, ",", " ") ?> DH</strong></td>
                        <td><?= $modes[$p["mode_paiement"]] ?? htmlspecialchars($p["mode_paiement"]) ?></td>
                        <td><code><?= htmlspecialchars($p["reference"]) ?></code></td>
                        <td>
                            <?php if ($p["statut"] === "en_attente"): ?>
                                <span class="badge attente">⏳ En attente</span>
                            <?php elseif ($p["statut"] === "confirme"): ?>
                                <span class="badge confirme">✅ Confirmé</span>
                            <?php else: ?>
                                <span class="badge refuse">❌ Refusé</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date("d/m/Y H:i", strtotime($p["date_paiement"])) ?></td>
                        <td><a class="recu" href="recu.php?id=<?= (int)$p["id"] ?>">📄 Voir</a></td>
                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="vide">
                <div style="font-size:50px;">📋</div>
                <h3>Aucun paiement</h3>
                <p>Vous n'avez encore effectué aucun paiement.</p>
                <p><a class="recu" href="cotisation.php">Payer ma cotisation</a></p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
