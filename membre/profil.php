<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$message = "";
$erreur = "";

/*
|--------------------------------------------------------------------------
| Mise à jour du profil
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["mettre_a_jour_profil"])) {

    $nom = trim($_POST["nom"]);
    $prenom = trim($_POST["prenom"]);
    $telephone = trim($_POST["telephone"]);

    if (empty($nom) || empty($prenom)) {

        $erreur = "Le nom et le prénom sont obligatoires.";

    } else {

        $stmt = $pdo->prepare("
            UPDATE users SET nom = ?, prenom = ?, telephone = ? WHERE id = ?
        ");

        $stmt->execute([$nom, $prenom, $telephone, $user_id]);

        $_SESSION["nom"] = $nom;
        $_SESSION["prenom"] = $prenom;

        $message = "Profil mis à jour avec succès.";
    }
}

/*
|--------------------------------------------------------------------------
| Changement de mot de passe
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["changer_mot_de_passe"])) {

    $actuel = $_POST["mot_de_passe_actuel"] ?? "";
    $nouveau = $_POST["nouveau_mot_de_passe"] ?? "";
    $confirmation = $_POST["confirmation_mot_de_passe"] ?? "";

    $stmt = $pdo->prepare("SELECT mot_de_passe FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $hash_actuel = $stmt->fetchColumn();

    if (!password_verify($actuel, $hash_actuel)) {

        $erreur = "Le mot de passe actuel est incorrect.";

    } elseif (strlen($nouveau) < 6) {

        $erreur = "Le nouveau mot de passe doit contenir au moins 6 caractères.";

    } elseif ($nouveau !== $confirmation) {

        $erreur = "Les deux mots de passe ne correspondent pas.";

    } else {

        $nouveau_hash = password_hash($nouveau, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("UPDATE users SET mot_de_passe = ? WHERE id = ?");
        $stmt->execute([$nouveau_hash, $user_id]);

        $message = "Mot de passe modifié avec succès.";
    }
}

/*
|--------------------------------------------------------------------------
| Récupérer les infos actuelles du membre
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("SELECT nom, prenom, email, telephone, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$membre = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>

<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Mon profil - AJEVAM</title>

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
            max-width: 700px;
            margin: 50px auto;
        }

        h2 {
            color: #174477;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin-top: 20px;
        }

        .card h3 {
            margin-top: 0;
            color: #174477;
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

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 6px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #174477;
        }

        input[disabled] {
            background: #f1f1f1;
            color: #777;
        }

        button {
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            border: none;
            border-radius: 7px;
            background: #198754;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #146c43;
        }

        .info-inscription {
            color: #888;
            font-size: 13px;
            margin-top: 15px;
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

    <h2>👤 Mon profil</h2>

    <?php if ($message): ?>
        <div class="message">✅ <?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($erreur): ?>
        <div class="error">❌ <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <div class="card">

        <h3>Informations personnelles</h3>

        <form method="POST">

            <label>Nom</label>
            <input type="text" name="nom" value="<?= htmlspecialchars($membre["nom"]) ?>" required>

            <label>Prénom</label>
            <input type="text" name="prenom" value="<?= htmlspecialchars($membre["prenom"]) ?>" required>

            <label>Email</label>
            <input type="email" value="<?= htmlspecialchars($membre["email"]) ?>" disabled>

            <label>Téléphone</label>
            <input type="text" name="telephone" value="<?= htmlspecialchars($membre["telephone"] ?? "") ?>">

            <button type="submit" name="mettre_a_jour_profil">💾 Mettre à jour mon profil</button>

            <p class="info-inscription">
                Membre depuis le <?= date("d/m/Y", strtotime($membre["created_at"])) ?>
            </p>

        </form>

    </div>

    <div class="card">

        <h3>Changer mon mot de passe</h3>

        <form method="POST">

            <label>Mot de passe actuel</label>
            <input type="password" name="mot_de_passe_actuel" required>

            <label>Nouveau mot de passe</label>
            <input type="password" name="nouveau_mot_de_passe" required minlength="6">

            <label>Confirmer le nouveau mot de passe</label>
            <input type="password" name="confirmation_mot_de_passe" required minlength="6">

            <button type="submit" name="changer_mot_de_passe">🔒 Changer mon mot de passe</button>

        </form>

    </div>

</div>

</body>
</html>
