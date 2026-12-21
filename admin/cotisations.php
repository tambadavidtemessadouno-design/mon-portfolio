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

$message = "";
$erreur = "";

/*
|--------------------------------------------------------------------------
| Mise à jour des bornes d'une cotisation
|--------------------------------------------------------------------------
| Ces valeurs sont utilisées par membre/cotisation.php pour valider
| le montant saisi par le membre : les modifier ici change donc
| immédiatement les règles appliquées côté membre.
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = (int)($_POST["id"] ?? 0);
    $montant_min = $_POST["montant_min"] ?? "";
    $montant_max = $_POST["montant_max"] ?? "";
    $description = trim($_POST["description"] ?? "");

    if (!is_numeric($montant_min) || !is_numeric($montant_max)) {

        $erreur = "Les montants doivent être numériques.";

    } elseif ((float)$montant_min > (float)$montant_max) {

        $erreur = "Le montant minimum ne peut pas être supérieur au maximum.";

    } else {

        $stmt = $pdo->prepare("
            UPDATE cotisations
            SET montant_min = ?, montant_max = ?, description = ?
            WHERE id = ?
        ");

        $stmt->execute([(float)$montant_min, (float)$montant_max, $description, $id]);

        $message = "Cotisation mise à jour avec succès.";
    }
}

$cotisations = $pdo->query("
    SELECT id, type_cotisation, montant_min, montant_max, description
    FROM cotisations
    ORDER BY type_cotisation
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Gestion des cotisations - AJEVAM</title>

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
            max-width: 900px;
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

        .message {
            background: #d1e7dd;
            color: #0f5132;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin-top: 25px;
        }

        .card h3 {
            margin-top: 0;
            color: #174477;
        }

        .type-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .type-mensuelle {
            background: #d1e7dd;
            color: #0f5132;
        }

        .type-annuelle {
            background: #cfe2ff;
            color: #084298;
        }

        .row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .field {
            flex: 1;
            min-width: 150px;
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 14px;
        }

        input, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: #174477;
        }

        button {
            padding: 12px 24px;
            border: none;
            border-radius: 7px;
            background: #198754;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            background: #146c43;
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

        <a href="dashboard.php">📊 Tableau de bord</a>
        <a href="membres.php">👥 Membres</a>
        <a href="cotisations.php">💰 Cotisations</a>
        <a href="rapports.php">📈 Rapports</a>
        <a href="../auth/logout.php">🚪 Déconnexion</a>

    </nav>

</header>

<div class="container">

    <div class="titre">
        <h2>💰 Gestion des cotisations</h2>
        <p>Définissez les montants minimum et maximum acceptés pour chaque type de cotisation.</p>
    </div>

    <?php if ($message): ?>
        <div class="message">✅ <?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($erreur): ?>
        <div class="error">❌ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <?php foreach ($cotisations as $c): ?>

        <div class="card">

            <span class="type-badge type-<?= $c["type_cotisation"] ?>">
                <?= $c["type_cotisation"] === "mensuelle" ? "🟢 Mensuelle" : "🔵 Annuelle" ?>
            </span>

            <form method="POST">

                <input type="hidden" name="id" value="<?= (int)$c["id"] ?>">

                <div class="row">

                    <div class="field">
                        <label>Montant minimum (DH)</label>
                        <input type="number" step="1" name="montant_min" value="<?= htmlspecialchars($c["montant_min"]) ?>" required>
                    </div>

                    <div class="field">
                        <label>Montant maximum (DH)</label>
                        <input type="number" step="1" name="montant_max" value="<?= htmlspecialchars($c["montant_max"]) ?>" required>
                    </div>

                </div>

                <div class="field">
                    <label>Description (visible en interne)</label>
                    <textarea name="description" rows="2"><?= htmlspecialchars($c["description"] ?? "") ?></textarea>
                </div>

                <button type="submit">💾 Enregistrer</button>

            </form>

        </div>

    <?php endforeach; ?>

</div>

</body>
</html>
