<?php

require_once "../config/database.php";

$message = "";
$type_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Récupération des données
    $nom = trim($_POST["nom"] ?? "");
    $prenom = trim($_POST["prenom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telephone = trim($_POST["telephone"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";

    // Vérification des champs
    if (
        empty($nom) ||
        empty($prenom) ||
        empty($email) ||
        empty($telephone) ||
        empty($mot_de_passe)
    ) {

        $message = "Veuillez remplir tous les champs.";
        $type_message = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Adresse email invalide.";
        $type_message = "error";

    } elseif (strlen($mot_de_passe) < 8) {

        $message = "Le mot de passe doit contenir au moins 8 caractères.";
        $type_message = "error";

    } else {

        try {

            // Vérifier si l'email existe déjà
            $verification = $pdo->prepare(
                "SELECT id FROM users WHERE email = ?"
            );

            $verification->execute([$email]);

            if ($verification->fetch()) {

                $message = "Cette adresse email existe déjà.";
                $type_message = "error";

            } else {

                // Chiffrer le mot de passe
                $hash = password_hash(
                    $mot_de_passe,
                    PASSWORD_DEFAULT
                );

                // Enregistrer le nouvel utilisateur
                $sql = "INSERT INTO users
                        (nom, prenom, email, telephone, mot_de_passe, role)
                        VALUES (?, ?, ?, ?, ?, ?)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $nom,
                    $prenom,
                    $email,
                    $telephone,
                    $hash,
                    "membre"
                ]);

                $message = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
                $type_message = "success";

            }

        } catch (PDOException $e) {

            $message = "Une erreur est survenue lors de l'inscription.";
            $type_message = "error";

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

    <style>

        .hero {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
        }

        .hero input {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            box-sizing: border-box;
        }

        .hero button {
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

    </style>

</head>

<body>

<div class="hero">

    <h1>Inscription AJEVAM</h1>

    <?php if (!empty($message)): ?>

        <div class="message <?= htmlspecialchars($type_message) ?>">

            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>

    <form method="POST">

        <input
            type="text"
            name="nom"
            placeholder="Nom"
            value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
            required
        >

        <input
            type="text"
            name="prenom"
            placeholder="Prénom"
            value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>"
            required
        >

        <input
            type="email"
            name="email"
            placeholder="Adresse email"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            required
        >

        <input
            type="tel"
            name="telephone"
            placeholder="Téléphone"
            value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>"
            required
        >

        <input
            type="password"
            name="mot_de_passe"
            placeholder="Mot de passe (8 caractères minimum)"
            minlength="8"
            required
        >

        <button type="submit" class="btn">

            Créer mon compte

        </button>

    </form>

    <p>
        Vous avez déjà un compte ?

        <a href="login.php">Connectez-vous</a>
    </p>

</div>

</body>

</html>
