<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| Vérifier la connexion du membre
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$erreur = "";

/*
|--------------------------------------------------------------------------
| Récupérer le membre connecté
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


/*
|--------------------------------------------------------------------------
| Charger les bornes de cotisation depuis la base (modifiables par
| l'admin dans admin/cotisations.php)
|--------------------------------------------------------------------------
*/

$stmtBornes = $pdo->query("
    SELECT type_cotisation, montant_min, montant_max
    FROM cotisations
");

$bornes = [];

foreach ($stmtBornes->fetchAll(PDO::FETCH_ASSOC) as $b) {
    $bornes[$b["type_cotisation"]] = [
        "min" => (float) $b["montant_min"],
        "max" => (float) $b["montant_max"],
    ];
}

// Valeurs de secours si la table est vide pour une raison quelconque
$bornes += [
    "mensuelle" => ["min" => 100, "max" => 1000],
    "annuelle"  => ["min" => 300, "max" => 1000],
];


/*
|--------------------------------------------------------------------------
| Traitement du formulaire
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $type = $_POST["type_cotisation"] ?? "";
    $montant = $_POST["montant"] ?? "";

    if (!in_array($type, ["mensuelle", "annuelle"], true)) {

        $erreur = "Veuillez choisir le type de cotisation.";

    } elseif (!is_numeric($montant)) {

        $erreur = "Veuillez saisir un montant valide.";

    } else {

        $montant = (float) $montant;

        /*
        | Bornes selon le type (chargées depuis la base)
        */

        $minimum = $bornes[$type]["min"];
        $maximum = $bornes[$type]["max"];


        /*
        | Vérification du montant
        */

        if ($montant < $minimum) {

            $erreur =
                "Le montant minimum pour une cotisation " .
                ($type === "mensuelle" ? "mensuelle" : "annuelle") .
                " est de " .
                $minimum .
                " DH.";

        } elseif ($montant > $maximum) {

            $erreur =
                "Le montant maximum autorisé est de " .
                $maximum .
                " DH.";

        } else {

            /*
            | Sauvegarder temporairement le choix
            */

            $_SESSION["cotisation"] = [
                "type" => $type,
                "montant" => $montant
            ];

            /*
            | Aller vers paiement.php
            */

            header("Location: paiement.php");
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

    <title>Cotisation - AJEVAM</title>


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
            width: 90%;
            max-width: 900px;
            margin: 50px auto;
        }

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

        .info {
            background: #eef5ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            line-height: 1.8;
        }

        label {
            display: block;
            margin-top: 20px;
            margin-bottom: 8px;
            font-weight: bold;
        }

        select,
        input {
            width: 100%;
            padding: 13px;

            border: 1px solid #ccc;
            border-radius: 7px;

            font-size: 16px;
        }

        select:focus,
        input:focus {
            outline: none;
            border-color: #174477;
        }

        .regles {
            background: #f8f9fa;

            border-left: 5px solid #174477;

            padding: 15px;

            margin-top: 20px;

            border-radius: 5px;
        }

        .regles p {
            margin: 7px 0;
        }

        .aide {
            margin-top: 8px;
            color: #666;
            font-size: 14px;
        }

        button {
            width: 100%;

            margin-top: 30px;

            padding: 15px;

            border: none;

            border-radius: 7px;

            background: #198754;

            color: white;

            font-size: 18px;

            cursor: pointer;
        }

        button:hover {
            background: #146c43;
        }

        .error {
            background: #f8d7da;

            color: #842029;

            padding: 15px;

            border-radius: 7px;

            margin-bottom: 20px;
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
            💳 Paiement de ma cotisation
        </h2>


        <div class="info">

            <strong>Membre :</strong>

            <?= htmlspecialchars(
                $membre["prenom"] . " " . $membre["nom"]
            ) ?>

            <br>

            <strong>Email :</strong>

            <?= htmlspecialchars(
                $membre["email"]
            ) ?>

        </div>


        <?php if ($erreur): ?>

            <div class="error">

                ❌
                <?= htmlspecialchars($erreur) ?>

            </div>

        <?php endif; ?>


        <form method="POST">


            <label for="type_cotisation">

                Type de cotisation

            </label>


            <select
                name="type_cotisation"
                id="type_cotisation"
                required
            >

                <option value="">

                    -- Choisir une période --

                </option>

                <option value="mensuelle">

                    🟢 Cotisation mensuelle

                </option>

                <option value="annuelle">

                    🔵 Cotisation annuelle

                </option>

            </select>


            <label for="montant">

                Montant à payer (DH)

            </label>


            <input
                type="number"
                name="montant"
                id="montant"
                min="<?= (int)$bornes['mensuelle']['min'] ?>"
                max="<?= (int)max($bornes['mensuelle']['max'], $bornes['annuelle']['max']) ?>"
                step="10"
                placeholder="Choisissez votre montant"
                required
            >


            <div
                class="aide"
                id="aide"
            >

                Choisissez d'abord le type de cotisation.

            </div>


            <div class="regles">

                <strong>
                    📌 Règles de cotisation AJEVAM
                </strong>

                <p>

                    🟢 Mensuelle :
                    <strong>minimum <?= (int)$bornes['mensuelle']['min'] ?> DH</strong>

                </p>

                <p>

                    🔵 Annuelle :
                    <strong>minimum <?= (int)$bornes['annuelle']['min'] ?> DH</strong>

                </p>

                <p>

                    💰 Le membre choisit lui-même
                    son montant.

                </p>

                <p>

                    🔒 Maximum :
                    <strong><?= (int)max($bornes['mensuelle']['max'], $bornes['annuelle']['max']) ?> DH</strong>

                </p>

            </div>


            <button type="submit">

                💳 Continuer vers le paiement

            </button>


        </form>

    </div>

</div>


<script>

// Bornes chargées dynamiquement depuis la base (admin/cotisations.php)
const bornes = <?= json_encode($bornes, JSON_NUMERIC_CHECK) ?>;

const typeCotisation =
    document.getElementById("type_cotisation");

const montant =
    document.getElementById("montant");

const aide =
    document.getElementById("aide");


typeCotisation.addEventListener(
    "change",
    function () {

        if (this.value === "mensuelle") {

            montant.min = bornes.mensuelle.min;

            montant.max = bornes.mensuelle.max;

            montant.placeholder =
                "Exemple : " + bornes.mensuelle.min;

            aide.innerHTML =
                "🟢 Mensuelle : minimum " +
                "<strong>" + bornes.mensuelle.min + " DH</strong>.";

        }

        else if (this.value === "annuelle") {

            montant.min = bornes.annuelle.min;

            montant.max = bornes.annuelle.max;

            montant.placeholder =
                "Exemple : " + bornes.annuelle.min;

            aide.innerHTML =
                "🔵 Annuelle : minimum " +
                "<strong>" + bornes.annuelle.min + " DH</strong>.";

        }

    }

);

</script>


</body>

</html>