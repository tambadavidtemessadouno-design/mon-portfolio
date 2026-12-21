<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Reçu introuvable.");
}

$paiement_id = (int) $_GET["id"];

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.montant,
        p.mode_paiement,
        p.reference,
        p.statut,
        p.date_paiement,
        u.nom,
        u.prenom,
        u.email,
        c.type_cotisation
    FROM paiements p
    INNER JOIN users u ON p.membre_id = u.id
    INNER JOIN cotisations c ON p.cotisation_id = c.id
    WHERE p.id = ? AND p.membre_id = ?
    LIMIT 1
");

$stmt->execute([$paiement_id, $user_id]);

$paiement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$paiement) {
    die("Reçu introuvable ou accès non autorisé.");
}

$modes = [
    "especes" => "Espèces",
    "virement" => "Virement bancaire",
    "en_ligne" => "Paiement en ligne",
];

$statuts = [
    "en_attente" => "En attente de confirmation",
    "confirme" => "Confirmé",
    "refuse" => "Refusé",
];

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Reçu #<?= $paiement["id"] ?> - AJEVAM</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
        }

        .barre-actions {
            background: #174477;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .barre-actions a, .barre-actions button {
            color: white;
            text-decoration: none;
            background: transparent;
            border: 1px solid white;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        .barre-actions a:hover, .barre-actions button:hover {
            background: rgba(255,255,255,0.15);
        }

        .recu-wrap {
            width: 90%;
            max-width: 650px;
            margin: 40px auto;
        }

        .recu {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            padding: 40px;
        }

        .recu-header {
            text-align: center;
            border-bottom: 3px solid #174477;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .recu-header h1 {
            color: #174477;
            margin: 0;
        }

        .recu-header p {
            color: #666;
            margin: 5px 0 0;
        }

        .ligne {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .ligne .label {
            color: #666;
        }

        .ligne .valeur {
            font-weight: bold;
            text-align: right;
        }

        .montant-total {
            text-align: center;
            margin: 25px 0;
            padding: 20px;
            background: #eef5ff;
            border-radius: 10px;
        }

        .montant-total .valeur {
            font-size: 32px;
            color: #198754;
            font-weight: bold;
        }

        .recu-footer {
            text-align: center;
            margin-top: 25px;
            color: #999;
            font-size: 13px;
        }

        @media print {

            .barre-actions {
                display: none;
            }

            .recu-wrap {
                margin: 0;
                width: 100%;
                max-width: none;
            }

            body {
                background: white;
            }

        }

    </style>

</head>

<body>

<div class="barre-actions">

    <a href="paiements.php">← Retour à mes paiements</a>
    <button onclick="window.print()">🖨️ Imprimer / Enregistrer en PDF</button>

</div>

<div class="recu-wrap">

    <div class="recu">

        <div class="recu-header">
            <h1>AJEVAM</h1>
            <p>Reçu de paiement de cotisation</p>
        </div>

        <div class="ligne">
            <span class="label">N° de reçu</span>
            <span class="valeur">#<?= str_pad((string)$paiement["id"], 6, "0", STR_PAD_LEFT) ?></span>
        </div>

        <div class="ligne">
            <span class="label">Membre</span>
            <span class="valeur"><?= htmlspecialchars($paiement["prenom"] . " " . $paiement["nom"]) ?></span>
        </div>

        <div class="ligne">
            <span class="label">Email</span>
            <span class="valeur"><?= htmlspecialchars($paiement["email"]) ?></span>
        </div>

        <div class="ligne">
            <span class="label">Type de cotisation</span>
            <span class="valeur"><?= $paiement["type_cotisation"] === "mensuelle" ? "Mensuelle" : "Annuelle" ?></span>
        </div>

        <div class="ligne">
            <span class="label">Mode de paiement</span>
            <span class="valeur"><?= $modes[$paiement["mode_paiement"]] ?? htmlspecialchars($paiement["mode_paiement"]) ?></span>
        </div>

        <div class="ligne">
            <span class="label">Référence</span>
            <span class="valeur"><?= htmlspecialchars($paiement["reference"]) ?></span>
        </div>

        <div class="ligne">
            <span class="label">Statut</span>
            <span class="valeur"><?= $statuts[$paiement["statut"]] ?? htmlspecialchars($paiement["statut"]) ?></span>
        </div>

        <div class="ligne">
            <span class="label">Date</span>
            <span class="valeur"><?= date("d/m/Y à H:i", strtotime($paiement["date_paiement"])) ?></span>
        </div>

        <div class="montant-total">
            <div class="label">Montant payé</div>
            <div class="valeur"><?= number_format((float)$paiement["montant"], 2, ",", " ") ?> DH</div>
        </div>

        <div class="recu-footer">
            Document généré automatiquement par la plateforme AJEVAM.<br>
            Ce reçu fait foi sous réserve de confirmation par l'administration.
        </div>

    </div>

</div>

</body>
</html>
