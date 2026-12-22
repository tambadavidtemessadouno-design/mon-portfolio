<?php

// Configuration des sessions
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax'
]);

session_start();

require_once "../config/database.php";

// Empêcher la mise en cache de la page
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

$message = "";

// Génération du token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Vérification CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Session invalide. Veuillez réessayer.";

    } else {

        $email = trim($_POST["email"] ?? "");
        $mot_de_passe = $_POST["mot_de_passe"] ?? "";

        if (empty($email) || empty($mot_de_passe)) {

            $message = "Veuillez remplir tous les champs.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Adresse email invalide.";

        } else {

            try {

                $stmt = $pdo->prepare(
                    "SELECT id, nom, prenom, email, mot_de_passe, role
                     FROM users
                     WHERE email = ?
                     LIMIT 1"
                );

                $stmt->execute([$email]);

                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (
                    $user &&
                    password_verify($mot_de_passe, $user["mot_de_passe"])
                ) {

                    // Vérification du rôle
                    if (!in_array($user["role"], ["admin", "membre"], true)) {

                        $message = "Rôle utilisateur non autorisé.";

                    } else {

                        // Nouvelle session sécurisée
                        session_regenerate_id(true);

                        $_SESSION["user_id"] = $user["id"];
                        $_SESSION["nom"] = $user["nom"];
                        $_SESSION["prenom"] = $user["prenom"];
                        $_SESSION["email"] = $user["email"];
                        $_SESSION["role"] = $user["role"];

                        // Nouveau token CSRF
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        // Redirection selon le rôle
                        if ($user["role"] === "admin") {

                            header("Location: ../admin/dashboard.php");

                        } else {

                            header("Location: ../membre/dashboard.php");

                        }

                        exit;
                    }

                } else {

                    $message = "Email ou mot de passe incorrect.";

                }

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $message = "Une erreur est survenue. Veuillez réessayer.";

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion - AJEVAM</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

<div class="hero">

    <h1>Connexion AJEVAM</h1>

    <?php if (!empty($message)): ?>

        <p role="alert">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>

    <?php endif; ?>

    <form method="POST" style="width:400px; max-width:100%;">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <input
            type="email"
            name="email"
            placeholder="Adresse email"
            autocomplete="username"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <input
            type="password"
            name="mot_de_passe"
            placeholder="Mot de passe"
            autocomplete="current-password"
            required
            style="width:100%; padding:12px; margin:8px 0;"
        >

        <button
            type="submit"
            class="btn"
            style="border:0; cursor:pointer;"
        >
            Se connecter
        </button>

    </form>

</div>

</body>

</html>
