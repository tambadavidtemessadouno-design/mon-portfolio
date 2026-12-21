<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| Vérifier que le membre est connecté
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];


/*
|--------------------------------------------------------------------------
| Vérifier l'identifiant du paiement
|--------------------------------------------------------------------------
*/

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Paiement introuvable.");
}

$paiement_id = (int) $_GET["id"];


/*
|--------------------------------------------------------------------------
| Récupérer le paiement
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.membre_id,
        p.cotisation_id,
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

    INNER JOIN users u
        ON p.membre_id = u.id

    INNER JOIN cotisations c
        ON p.cotisation_id = c.id

    WHERE p.id = ?
    AND p.membre_id = ?

    LIMIT 1
");

$stmt->execute([
    $paiement_id,
    $user_id
]);

$paiement = $stmt->fetch(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| Vérifier le paiement
|--------------------------------------------------------------------------
*/

if (!$paiement) {
    die("Paiement introuvable ou accès non autorisé.");
}


/*
|--------------------------------------------------------------------------
| Traduction du mode de paiement
|--------------------------------------------------------------------------
*/

$modes = [

    "especes" => "💵 Espèces",

    "virement" => "🏦 Virement bancaire",

    "en_ligne" => "💳 Paiement en ligne"

];

$mode_affichage =
    $modes[$paiement["mode_paiement"]]
    ?? $paiement["mode_paiement"];


/*
|--------------------------------------------------------------------------
| Traduction du statut
|--------------------------------------------------------------------------
*/

$statuts = [

    "en_attente" => "⏳ En attente",

    "confirme" => "✅ Confirmé",

    "paye" => "✅ Payé",

    "refuse" => "❌ Refusé"

];

$statut_affichage =
    $statuts[$paiement["statut"]]
    ?? $paiement["statut"];


/*
|--------------------------------------------------------------------------
| Type de cotisation
|--------------------------------------------------------------------------
*/

if ($paiement["type_cotisation"] === "mensuelle") {

    $type_affichage =
        "🟢 Cotisation mensuelle";

} else {

    $type_affichage =
        "🔵 Cotisation annuelle";
}

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Confirmation paiement - AJEVAM
    </title>


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family: Arial, sans-serif;

            background: #f4f7fb;

        }


        /* HEADER */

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


        /* CONTENEUR */

        .container {

            width: 90%;

            max-width: 750px;

            margin: 50px auto;

        }


        /* CARTE */

        .card {

            background: white;

            border-radius: 15px;

            padding: 40px;

            box-shadow:
                0 4px 20px rgba(0,0,0,0.08);

        }


        /* SUCCÈS */

        .success {

            text-align: center;

            margin-bottom: 30px;

        }


        .success-icon {

            width: 80px;

            height: 80px;

            margin: auto;

            border-radius: 50%;

            background: #d1e7dd;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 40px;

        }


        .success h2 {

            color: #198754;

            margin-bottom: 5px;

        }


        .success p {

            color: #666;

        }


        /* RÉCAPITULATIF */

        .resume {

            border: 1px solid #ddd;

            border-radius: 10px;

            overflow: hidden;

            margin-top: 25px;

        }


        .ligne {

            display: flex;

            justify-content: space-between;

            gap: 20px;

            padding: 15px 20px;

            border-bottom: 1px solid #eee;

        }


        .ligne:last-child {

            border-bottom: none;

        }


        .ligne .label {

            color: #666;

        }


        .ligne .valeur {

            font-weight: bold;

            text-align: right;

        }


        .montant {

            color: #198754;

            font-size: 22px;

        }


        .reference {

            color: #174477;

            font-family: monospace;

        }


        /* BOUTONS */

        .actions {

            display: flex;

            gap: 15px;

            margin-top: 30px;

        }


        .btn {

            flex: 1;

            padding: 14px;

            border-radius: 8px;

            text-align: center;

            text-decoration: none;

            font-size: 16px;

        }


        .btn-principal {

            background: #174477;

            color: white;

        }


        .btn-principal:hover {

            background: #10345d;

        }


        .btn-secondaire {

            background: #e9ecef;

            color: #333;

        }


        .btn-secondaire:hover {

            background: #dfe2e5;

        }


        .note {

            margin-top: 25px;

            padding: 15px;

            background: #fff3cd;

            color: #664d03;

            border-radius: 8px;

            font-size: 14px;

            line-height: 1.5;

        }


        @media (max-width: 600px) {

            .header {

                padding: 20px;

            }


            .header nav {

                margin-top: 15px;

                flex-direction: column;

                gap: 10px;

            }


            .container {

                width: 95%;

                margin: 25px auto;

            }


            .card {

                padding: 25px 20px;

            }


            .ligne {

                flex-direction: column;

                gap: 5px;

            }


            .ligne .valeur {

                text-align: left;

            }


            .actions {

                flex-direction: column;

            }

        }

    </style>

</head>


<body>


<header class="header">

    <h1>AJEVAM</h1>


    <nav>

        <a href="dashboard.php">
            Tableau de bord
        </a>

        <a href="paiements.php">
            Mes paiements
        </a>

        <a href="../auth/logout.php">
            Déconnexion
        </a>

    </nav>

</header>


<div class="container">

    <div class="card">


        <!-- SUCCÈS -->

        <div class="success">

            <div class="success-icon">

                ✓

            </div>


            <h2>

                Paiement enregistré !

            </h2>


            <p>

                Votre demande de paiement
                a bien été enregistrée.

            </p>

        </div>



        <!-- RÉCAPITULATIF -->

        <div class="resume">


            <div class="ligne">

                <span class="label">
                    Membre
                </span>

                <span class="valeur">

                    <?= htmlspecialchars(
                        $paiement["prenom"] .
                        " " .
                        $paiement["nom"]
                    ) ?>

                </span>

            </div>


            <div class="ligne">

                <span class="label">
                    Email
                </span>

                <span class="valeur">

                    <?= htmlspecialchars(
                        $paiement["email"]
                    ) ?>

                </span>

            </div>


            <div class="ligne">

                <span class="label">
                    Type
                </span>

                <span class="valeur">

                    <?= $type_affichage ?>

                </span>

            </div>


            <div class="ligne">

                <span class="label">
                    Montant
                </span>

                <span class="valeur montant">

                    <?= number_format(
                        $paiement["montant"],
                        2,
                        ",",
                        " "
                    ) ?>

                    DH

                </span>

            </div>


            <div class="ligne">

                <span class="label">
                    Mode de paiement
                </span>

                <span class="valeur">

                    <?= htmlspecialchars(
                        $mode_affichage
                    ) ?>

                </span>

            </div>


            <div class="ligne">

                <span class="label">
                    Référence
                </span>

                <span class="valeur reference">

                    <?= htmlspecialchars(
                        $paiement["reference"]
                    ) ?>

                </span>

            </div>


            <div class="ligne">

                <span class="label">
                    Statut
                </span>

                <span class="valeur">

                    <?= htmlspecialchars(
                        $statut_affichage
                    ) ?>

                </span>

            </div>


            <div class="ligne">

                <span class="label">
                    Date
                </span>

                <span class="valeur">

                    <?= date(
                        "d/m/Y à H:i",
                        strtotime(
                            $paiement["date_paiement"]
                        )
                    ) ?>

                </span>

            </div>


        </div>



        <!-- NOTE -->

        <?php if ($paiement["statut"] === "en_attente"): ?>

            <div class="note">

                ⏳ <strong>Paiement en attente :</strong>

                votre paiement doit encore être
                vérifié par l'administration AJEVAM.

                Une fois validé, son statut passera
                à <strong>Confirmé</strong>.

            </div>

        <?php endif; ?>



        <!-- ACTIONS -->

        <div class="actions">


            <a
                href="dashboard.php"
                class="btn btn-principal"
            >

                🏠 Tableau de bord

            </a>


            <a
                href="paiements.php"
                class="btn btn-secondaire"
            >

                📋 Mes paiements

            </a>


        </div>


    </div>

</div>


</body>

</html>