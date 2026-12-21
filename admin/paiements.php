<?php

session_start();

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| Vérification de connexion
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
| Récupérer les paiements
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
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

    INNER JOIN users u
        ON p.membre_id = u.id

    INNER JOIN cotisations c
        ON p.cotisation_id = c.id

    ORDER BY p.date_paiement DESC
");

$paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| Compter les statuts
|--------------------------------------------------------------------------
*/

$total = count($paiements);

$en_attente = 0;
$confirmes = 0;
$refuses = 0;

foreach ($paiements as $paiement) {

    if ($paiement["statut"] === "en_attente") {
        $en_attente++;
    }

    if (
        $paiement["statut"] === "confirme" ||
        $paiement["statut"] === "paye"
    ) {
        $confirmes++;
    }

    if ($paiement["statut"] === "refuse") {
        $refuses++;
    }
}

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Gestion des paiements - AJEVAM
    </title>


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

            width: 95%;

            max-width: 1400px;

            margin: 35px auto;
        }


        /* TITRE */

        .titre {

            margin-bottom: 25px;
        }


        .titre h2 {

            color: #174477;

            margin-bottom: 5px;
        }


        .titre p {

            color: #666;
        }


        /* STATISTIQUES */

        .stats {

            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 20px;

            margin-bottom: 30px;
        }


        .stat {

            background: white;

            padding: 22px;

            border-radius: 12px;

            box-shadow:
                0 3px 12px rgba(0,0,0,0.07);
        }


        .stat .icone {

            font-size: 28px;

            margin-bottom: 10px;
        }


        .stat .nombre {

            font-size: 28px;

            font-weight: bold;

            color: #174477;
        }


        .stat .texte {

            color: #666;

            margin-top: 5px;
        }


        /* TABLE */

        .table-card {

            background: white;

            border-radius: 12px;

            padding: 25px;

            box-shadow:
                0 3px 12px rgba(0,0,0,0.07);

            overflow-x: auto;
        }


        .table-header {

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-bottom: 20px;

            gap: 15px;

            flex-wrap: wrap;
        }


        .table-header h3 {

            margin: 0;

            color: #174477;
        }


        #recherche {

            padding: 11px 15px;

            border: 1px solid #ccc;

            border-radius: 7px;

            width: 280px;

            font-size: 15px;
        }


        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 1000px;
        }


        th {

            background: #174477;

            color: white;

            padding: 13px;

            text-align: left;
        }


        td {

            padding: 13px;

            border-bottom: 1px solid #eee;
        }


        tr:hover {

            background: #f8fbff;
        }


        /* BADGES */

        .badge {

            display: inline-block;

            padding: 6px 10px;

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


        /* BOUTONS */

        .btn {

            border: none;

            padding: 8px 12px;

            border-radius: 6px;

            cursor: pointer;

            color: white;

            font-size: 13px;

            margin: 2px;
        }


        .btn-valider {

            background: #198754;
        }


        .btn-valider:hover {

            background: #146c43;
        }


        .btn-refuser {

            background: #dc3545;
        }


        .btn-refuser:hover {

            background: #bb2d3b;
        }


        .btn:disabled {

            background: #aaa;

            cursor: not-allowed;
        }


        /* AUCUN PAIEMENT */

        .vide {

            text-align: center;

            padding: 50px;

            color: #777;
        }


        @media (max-width: 900px) {

            .stats {

                grid-template-columns:
                    repeat(2, 1fr);
            }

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


            .stats {

                grid-template-columns: 1fr;
            }


            #recherche {

                width: 100%;
            }

        }

    </style>

</head>


<body>


<!-- ==========================================================
     HEADER
========================================================== -->

<header class="header">

    <h1>
        AJEVAM
    </h1>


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

        <a href="rapports.php">
            📈 Rapports
        </a>

        <a href="../auth/logout.php">
            🚪 Déconnexion
        </a>

    </nav>

</header>



<!-- ==========================================================
     CONTENU
========================================================== -->

<div class="container">


    <div class="titre">

        <h2>
            💳 Gestion des paiements
        </h2>

        <p>
            Consultez et gérez les paiements
            des cotisations AJEVAM.
        </p>

    </div>



    <!-- ======================================================
         STATISTIQUES
    ======================================================= -->

    <div class="stats">


        <div class="stat">

            <div class="icone">
                💳
            </div>

            <div class="nombre">
                <?= $total ?>
            </div>

            <div class="texte">
                Total des paiements
            </div>

        </div>


        <div class="stat">

            <div class="icone">
                ⏳
            </div>

            <div class="nombre">
                <?= $en_attente ?>
            </div>

            <div class="texte">
                En attente
            </div>

        </div>


        <div class="stat">

            <div class="icone">
                ✅
            </div>

            <div class="nombre">
                <?= $confirmes ?>
            </div>

            <div class="texte">
                Confirmés
            </div>

        </div>


        <div class="stat">

            <div class="icone">
                ❌
            </div>

            <div class="nombre">
                <?= $refuses ?>
            </div>

            <div class="texte">
                Refusés
            </div>

        </div>

    </div>



    <!-- ======================================================
         TABLEAU
    ======================================================= -->

    <div class="table-card">


        <div class="table-header">

            <h3>
                Liste des paiements
            </h3>


            <input
                type="text"
                id="recherche"
                placeholder="🔎 Rechercher un membre..."
            >

        </div>



        <?php if (count($paiements) > 0): ?>


            <table id="tablePaiements">


                <thead>

                    <tr>

                        <th>
                            Membre
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Type
                        </th>

                        <th>
                            Montant
                        </th>

                        <th>
                            Mode
                        </th>

                        <th>
                            Référence
                        </th>

                        <th>
                            Statut
                        </th>

                        <th>
                            Date
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php foreach ($paiements as $paiement): ?>


                    <tr>


                        <td>

                            <?= htmlspecialchars(
                                $paiement["prenom"] .
                                " " .
                                $paiement["nom"]
                            ) ?>

                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $paiement["email"]
                            ) ?>

                        </td>


                        <td>

                            <?php if (
                                $paiement["type_cotisation"]
                                === "mensuelle"
                            ): ?>

                                🟢 Mensuelle

                            <?php else: ?>

                                🔵 Annuelle

                            <?php endif; ?>

                        </td>


                        <td>

                            <strong>

                                <?= number_format(
                                    $paiement["montant"],
                                    2,
                                    ",",
                                    " "
                                ) ?>

                                DH

                            </strong>

                        </td>


                        <td>

                            <?php

                            $modes = [

                                "especes" =>
                                    "💵 Espèces",

                                "virement" =>
                                    "🏦 Virement",

                                "en_ligne" =>
                                    "💳 En ligne"

                            ];

                            echo htmlspecialchars(
                                $modes[
                                    $paiement["mode_paiement"]
                                ]
                                ?? $paiement["mode_paiement"]
                            );

                            ?>

                        </td>


                        <td>

                            <code>

                                <?= htmlspecialchars(
                                    $paiement["reference"]
                                ) ?>

                            </code>

                        </td>


                        <td>


                            <?php if (
                                $paiement["statut"]
                                === "en_attente"
                            ): ?>

                                <span
                                    class="badge attente"
                                >
                                    ⏳ En attente
                                </span>


                            <?php elseif (
                                $paiement["statut"]
                                === "confirme"
                                ||
                                $paiement["statut"]
                                === "paye"
                            ): ?>

                                <span
                                    class="badge confirme"
                                >
                                    ✅ Confirmé
                                </span>


                            <?php else: ?>

                                <span
                                    class="badge refuse"
                                >
                                    ❌ Refusé
                                </span>

                            <?php endif; ?>


                        </td>


                        <td>

                            <?= date(
                                "d/m/Y H:i",
                                strtotime(
                                    $paiement[
                                        "date_paiement"
                                    ]
                                )
                            ) ?>

                        </td>


                        <td>


                            <?php if (
                                $paiement["statut"]
                                === "en_attente"
                            ): ?>


                                <form
                                    method="POST"
                                    action="traiter_paiement.php"
                                    style="display:inline;"
                                >

                                    <input
                                        type="hidden"
                                        name="paiement_id"
                                        value="<?= $paiement["id"] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="confirmer"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-valider"
                                        onclick="
                                            return confirm(
                                                'Confirmer ce paiement ?'
                                            );
                                        "
                                    >
                                        ✅ Valider
                                    </button>

                                </form>


                                <form
                                    method="POST"
                                    action="traiter_paiement.php"
                                    style="display:inline;"
                                >

                                    <input
                                        type="hidden"
                                        name="paiement_id"
                                        value="<?= $paiement["id"] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="refuser"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-refuser"
                                        onclick="
                                            return confirm(
                                                'Refuser ce paiement ?'
                                            );
                                        "
                                    >
                                        ❌ Refuser
                                    </button>

                                </form>


                            <?php else: ?>

                                <span>
                                    —
                                </span>

                            <?php endif; ?>


                        </td>


                    </tr>


                <?php endforeach; ?>


                </tbody>

            </table>


        <?php else: ?>


            <div class="vide">

                <div style="font-size:50px;">
                    💳
                </div>

                <h3>
                    Aucun paiement
                </h3>

                <p>
                    Aucun paiement n'a encore été enregistré.
                </p>

            </div>


        <?php endif; ?>


    </div>


</div>



<script>

/*
|--------------------------------------------------------------------------
| Recherche des paiements
|--------------------------------------------------------------------------
*/

const recherche =
    document.getElementById("recherche");

recherche.addEventListener(
    "keyup",
    function () {

        const texte =
            this.value.toLowerCase();

        const lignes =
            document.querySelectorAll(
                "#tablePaiements tbody tr"
            );

        lignes.forEach(function (ligne) {

            const contenu =
                ligne.textContent.toLowerCase();

            if (contenu.includes(texte)) {

                ligne.style.display = "";

            } else {

                ligne.style.display = "none";

            }

        });

    }
);

</script>


</body>

</html>