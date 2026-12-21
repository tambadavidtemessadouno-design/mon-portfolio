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
| Vérifier qu'une cotisation a été choisie
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["cotisation"])) {
    header("Location: cotisation.php");
    exit;
}


$type = $_SESSION["cotisation"]["type"];
$montant = (float) $_SESSION["cotisation"]["montant"];


/*
|--------------------------------------------------------------------------
| Récupérer les informations du membre
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id, nom, prenom, email
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$user_id]);

$membre = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$membre) {
    die("Membre introuvable.");
}


$erreur = "";


/*
|--------------------------------------------------------------------------
| Traitement du paiement
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $mode = $_POST["mode_paiement"] ?? "";

    /*
    | Vérifier le mode
    */

    $modes_acceptes = [
        "especes",
        "virement",
        "en_ligne"
    ];
    if (!in_array($mode, $modes_acceptes, true)) {

        $erreur = "Veuillez choisir un mode de paiement.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | Chercher la cotisation correspondante
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            SELECT id
            FROM cotisations
            WHERE type_cotisation = ?
            LIMIT 1
        ");

        $stmt->execute([$type]);

        $cotisation = $stmt->fetch(PDO::FETCH_ASSOC);


        if (!$cotisation) {

            $erreur =
                "La cotisation sélectionnée est introuvable.";

        } else {

            /*
            |--------------------------------------------------------------------------
            | Générer une référence
            |--------------------------------------------------------------------------
            */

            $reference =
                "AJV-" .
                date("YmdHis") .
                "-" .
                $user_id;


            /*
            |--------------------------------------------------------------------------
            | Enregistrer le paiement
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                INSERT INTO paiements
                (
                    membre_id,
                    cotisation_id,
                    montant,
                    mode_paiement,
                    reference,
                    statut,
                    date_paiement
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    'en_attente',
                    NOW()
                )
            ");


            $stmt->execute([
                $user_id,
                $cotisation["id"],
                $montant,
                $mode,
                $reference
            ]);


            /*
            |--------------------------------------------------------------------------
            | Récupérer l'identifiant du paiement
            |--------------------------------------------------------------------------
            */

            $paiement_id = $pdo->lastInsertId();


            /*
            |--------------------------------------------------------------------------
            | Nettoyer la session
            |--------------------------------------------------------------------------
            */

            unset($_SESSION["cotisation"]);


            /*
            |--------------------------------------------------------------------------
            | Redirection : paiement en ligne -> passerelle, sinon -> confirmation
            |--------------------------------------------------------------------------
            */

            if ($mode === "en_ligne") {

                header(
                    "Location: ../paiement/payer.php?id=" .
                    $paiement_id
                );

            } else {

                header(
                    "Location: confirmation_paiement.php?id=" .
                    $paiement_id
                );
            }

            exit;
        }
    }
}

?>


<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Paiement - AJEVAM</title>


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

            max-width: 800px;

            margin: 50px auto;

        }


        /* CARTE */

        .card {

            background: white;

            padding: 35px;

            border-radius: 12px;

            box-shadow:
                0 4px 15px rgba(0,0,0,0.08);

        }


        h2 {

            color: #174477;

            text-align: center;

            margin-bottom: 30px;

        }


        /* RÉCAPITULATIF */

        .resume {

            background: #eef5ff;

            border-radius: 10px;

            padding: 20px;

            margin-bottom: 30px;

        }


        .resume p {

            margin: 10px 0;

            font-size: 17px;

        }


        .montant {

            font-size: 28px;

            font-weight: bold;

            color: #198754;

        }


        /* ERREUR */

        .error {

            background: #f8d7da;

            color: #842029;

            padding: 15px;

            border-radius: 7px;

            margin-bottom: 20px;

        }


        /* MODE DE PAIEMENT */

        .mode {

            display: block;

            border: 2px solid #ddd;

            border-radius: 10px;

            padding: 18px;

            margin-bottom: 15px;

            cursor: pointer;

            transition: 0.2s;

        }


        .mode:hover {

            border-color: #174477;

            background: #f5f9ff;

        }


        .mode input {

            margin-right: 10px;

        }


        .mode strong {

            font-size: 17px;

        }


        .description {

            display: block;

            margin-top: 6px;

            margin-left: 25px;

            color: #666;

            font-size: 14px;

        }


        /* BOUTON */

        button {

            width: 100%;

            padding: 16px;

            margin-top: 20px;

            border: none;

            border-radius: 8px;

            background: #198754;

            color: white;

            font-size: 18px;

            cursor: pointer;

        }


        button:hover {

            background: #146c43;

        }


        /* RETOUR */

        .retour {

            display: block;

            text-align: center;

            margin-top: 20px;

            color: #174477;

            text-decoration: none;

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

                padding: 20px;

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


        <h2>
            💳 Paiement de la cotisation
        </h2>


        <!-- RÉSUMÉ -->

        <div class="resume">

            <p>

                <strong>Membre :</strong>

                <?= htmlspecialchars(
                    $membre["prenom"] .
                    " " .
                    $membre["nom"]
                ) ?>

            </p>


            <p>

                <strong>Email :</strong>

                <?= htmlspecialchars(
                    $membre["email"]
                ) ?>

            </p>


            <p>

                <strong>Type :</strong>

                <?php if ($type === "mensuelle"): ?>

                    🟢 Cotisation mensuelle

                <?php else: ?>

                    🔵 Cotisation annuelle

                <?php endif; ?>

            </p>


            <p>

                <strong>Montant :</strong>

                <span class="montant">

                    <?= number_format(
                        $montant,
                        2,
                        ",",
                        " "
                    ) ?>

                    DH

                </span>

            </p>

        </div>


        <!-- ERREUR -->

        <?php if ($erreur): ?>

            <div class="error">

                ❌
                <?= htmlspecialchars($erreur) ?>

            </div>

        <?php endif; ?>


        <!-- FORMULAIRE -->

        <form method="POST">


            <h3>
                Choisissez votre mode de paiement
            </h3>


            <!-- ESPÈCES -->

            <label class="mode">

                <input
                    type="radio"
                    name="mode_paiement"
                    value="especes"
                    required
                >

                <strong>
                    💵 Espèces
                </strong>

                <span class="description">

                    Paiement directement auprès
                    de l'AJEVAM.

                </span>

            </label>


            <!-- VIREMENT -->

            <label class="mode">

                <input
                    type="radio"
                    name="mode_paiement"
                    value="virement"
                >

                <strong>
                    🏦 Virement bancaire
                </strong>

                <span class="description">

                    Effectuez un virement bancaire
                    vers le compte de l'AJEVAM.

                </span>

            </label>


            <!-- PAIEMENT EN LIGNE -->

            <label class="mode">

                <input
                    type="radio"
                    name="mode_paiement"
                    value="en_ligne"
                >

                <strong>
                    💳 Paiement en ligne
                </strong>

                <span class="description">

                    Paiement électronique sécurisé.

                </span>

            </label>


            <button type="submit">

                ✅ Confirmer le paiement

            </button>


        </form>


        <a
            href="cotisation.php"
            class="retour"
        >

            ← Modifier ma cotisation

        </a>


    </div>

</div>


</body>

</html>