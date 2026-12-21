<?php

require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = trim($_POST["nom"]);
    $prenom = trim($_POST["prenom"]);
    $email = trim($_POST["email"]);
    $telephone = trim($_POST["telephone"]);
    $mot_de_passe = $_POST["mot_de_passe"];

    if (
        empty($nom) ||
        empty($prenom) ||
        empty($email) ||
        empty($mot_de_passe)
    ) {

        $message = "Veuillez remplir tous les champs obligatoires.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Adresse email invalide.";

    } elseif (strlen($mot_de_passe) < 6) {

        $message = "Le mot de passe doit contenir au moins 6 caractères.";

    } else {

        $verification = $pdo->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $verification->execute([$email]);

        if ($verification->fetch()) {

            $message = "Cette adresse email existe déjà.";

        } else {

            $hash = password_hash(
                $mot_de_passe,
                PASSWORD_DEFAULT
            );

            $sql = "
                INSERT INTO users
                (nom, prenom, email, telephone, mot_de_passe)
                VALUES (?, ?, ?, ?, ?)
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $nom,
                $prenom,
                $email,
                $telephone,
                $hash
            ]);

            $message = "Inscription réussie. Vous pouvez maintenant vous connecter.";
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

    <title>Inscription - AJEVAM</title>

    <link rel="stylesheet"
          href="../assets/css/style.css">

</head>

<body>

<div class="hero">

    <h1>Inscription AJEVAM</h1>

    <?php if ($message): ?>

        <p>
            <?= htmlspecialchars($message) ?>
        </p>

    <?php endif; ?>


    <form method="POST"
          style="width:400px; max-width:100%;">

        <input
            type="text"
            name="nom"
            placeholder="Nom"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <input
            type="text"
            name="prenom"
            placeholder="Prénom"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <input
            type="email"
            name="email"
            placeholder="Adresse email"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <input
            type="tel"
            name="telephone"
            placeholder="Téléphone"
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <input
            type="password"
            name="mot_de_passe"
            placeholder="Mot de passe"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <button
            type="submit"
            class="btn"
            style="border:0; cursor:pointer;"
        >
            Créer mon compte
        </button>

    </form>

    <br>

    <a href="login.php">
        J'ai déjà un compte
    </a>

</div>

</body>
</html>