<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| ⚠️ IMPORTANT
|--------------------------------------------------------------------------
| Aucune passerelle bancaire réelle (CMI, PayPal, Stripe...) n'est
| configurée pour l'instant. Cette page simule le paiement en ligne :
| elle affiche un récapitulatif et un bouton "Payer maintenant" qui
| déclenche directement la confirmation, sans réel débit bancaire.
|
| Pour brancher une vraie passerelle plus tard :
| 1. Remplacer le formulaire ci-dessous par le formulaire de la
|    passerelle (champs + URL fournis par votre prestataire).
| 2. confirmation.php ne devra plus confirmer automatiquement, mais
|    vérifier la réponse signée renvoyée par la passerelle.
| 3. callback.php devra vérifier et traiter la notification
|    serveur-à-serveur envoyée par la passerelle.
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Paiement introuvable.");
}

$paiement_id = (int) $_GET["id"];

$stmt = $pdo->prepare("
    SELECT p.*, u.nom, u.prenom, u.email, c.type_cotisation
    FROM paiements p
    INNER JOIN users u ON p.membre_id = u.id
    INNER JOIN cotisations c ON p.cotisation_id = c.id
    WHERE p.id = ? AND p.membre_id = ?
    LIMIT 1
");

$stmt->execute([$paiement_id, $user_id]);

$paiement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$paiement) {
    die("Paiement introuvable ou accès non autorisé.");
}

if ($paiement["mode_paiement"] !== "en_ligne") {
    header("Location: ../membre/confirmation_paiement.php?id=" . $paiement_id);
    exit;
}

if ($paiement["statut"] !== "en_attente") {
    header("Location: ../membre/confirmation_paiement.php?id=" . $paiement_id);
    exit;
}

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Paiement en ligne - AJEVAM</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
        }

        .container {
            width: 90%;
            max-width: 500px;
            margin: 60px auto;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 35px;
            text-align: center;
        }

        .banque-logo {
            font-size: 40px;
            margin-bottom: 10px;
        }

        h2 {
            color: #174477;
            margin-bottom: 5px;
        }

        .sous-titre {
            color: #888;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .montant {
            font-size: 36px;
            font-weight: bold;
            color: #198754;
            margin: 20px 0;
        }

        .details {
            text-align: left;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            font-size: 14px;
            color: #555;
        }

        .details p {
            margin: 6px 0;
        }

        .avertissement {
            background: #fff3cd;
            color: #664d03;
            padding: 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 20px;
            text-align: left;
        }

        button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            background: #198754;
            color: white;
            font-size: 17px;
            cursor: pointer;
        }

        button:hover {
            background: #146c43;
        }

        .retour {
            display: block;
            margin-top: 18px;
            color: #174477;
            text-decoration: none;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="card">

        <div class="banque-logo">🏦</div>

        <h2>Paiement sécurisé</h2>
        <div class="sous-titre">Passerelle de paiement AJEVAM</div>

        <div class="montant">
            <?= number_format((float)$paiement["montant"], 2, ",", " ") ?> DH
        </div>

        <div class="details">
            <p><strong>Membre :</strong> <?= htmlspecialchars($paiement["prenom"] . " " . $paiement["nom"]) ?></p>
            <p><strong>Référence :</strong> <?= htmlspecialchars($paiement["reference"]) ?></p>
            <p><strong>Cotisation :</strong> <?= $paiement["type_cotisation"] === "mensuelle" ? "Mensuelle" : "Annuelle" ?></p>
        </div>

        <div class="avertissement">
            ⚠️ Mode démonstration : aucune passerelle bancaire réelle
            n'est encore connectée. Cliquer sur "Payer" simule un
            paiement réussi.
        </div>

        <form method="POST" action="confirmation.php">
            <input type="hidden" name="paiement_id" value="<?= (int)$paiement["id"] ?>">
            <button type="submit">🔒 Payer maintenant</button>
        </form>

        <a class="retour" href="../membre/paiement.php">← Annuler et revenir</a>

    </div>

</div>

</body>
</html>
