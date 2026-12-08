<?php
// se connecter
// Sécurité : après 3 mots de passe faux, le compte est bloqué 15 minutes.
require __DIR__ . '/inc/init.php';

if (isset($_SESSION['membre'])) {
    rediriger('index.php');
}

$email = trim($_POST['email'] ?? '');
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $membre = requete($pdo,
        'SELECT id, mot_de_passe, est_benevole, tentatives, bloque_jusqua FROM membres WHERE email = :email',
        ['email' => $email]
    )->fetch();

    if ($membre && $membre['bloque_jusqua'] !== null && $membre['bloque_jusqua'] > date('Y-m-d H:i:s')) {
        // Le compte est bloqué : on ne regarde même pas le mot de passe
        $minutes = (int) ceil((strtotime($membre['bloque_jusqua']) - time()) / 60);
        $erreur = "Trop d’essais. Pour votre sécurité, réessayez dans $minutes minute(s).";
    } elseif ($membre && password_verify($_POST['mdp'] ?? '', $membre['mot_de_passe'])) {
        // Le bon mot de passe : le compteur repart à zéro
        requete($pdo, 'UPDATE membres SET tentatives = 0, bloque_jusqua = NULL WHERE id = :id', ['id' => $membre['id']]);

        // Nouvelle clé de session : l'ancienne ne peut pas être réutilisée.
        // La session ne garde que le numéro du membre (jamais le mot de passe) :
        // le pseudo et le rôle sont relus à chaque page (inc/init.php).
        session_regenerate_id(true);
        $_SESSION['membre'] = ['id' => $membre['id']];
        rediriger($membre['est_benevole'] ? 'admin/emprunts.php' : 'mes-emprunts.php');
    } else {
        // Mauvais mot de passe (ou e-mail inconnu)
        $erreur = "E-mail ou mot de passe incorrect.";
        if ($membre) {
            $tentatives = $membre['tentatives'] + 1;
            $bloqueJusqua = null;
            if ($tentatives >= MAX_TENTATIVES) {
                // 3e erreur : le compte est bloqué 15 minutes
                $tentatives = 0;
                $bloqueJusqua = date('Y-m-d H:i:s', time() + MINUTES_BLOCAGE * 60);
                $erreur = "Mot de passe incorrect " . MAX_TENTATIVES . " fois : réessayez dans " . MINUTES_BLOCAGE . " minutes.";
            } else {
                $erreur .= " Encore " . (MAX_TENTATIVES - $tentatives) . " essai(s) avant un blocage de " . MINUTES_BLOCAGE . " minutes.";
            }
            requete($pdo,
                'UPDATE membres SET tentatives = :tentatives, bloque_jusqua = :bloque WHERE id = :id',
                ['tentatives' => $tentatives, 'bloque' => $bloqueJusqua, 'id' => $membre['id']]
            );
        }
    }
}

$titre = 'Connexion';
require __DIR__ . '/inc/header.php';
?>

<form class="formulaire formulaire-etroit" method="post">
    <h1>Déjà membre ?</h1>
    <p class="gris">Connectez-vous pour réserver un outil. Pas encore de compte ? <a href="inscription.php">Créez-le ici</a>.</p>

    <?php if ($erreur !== ''): ?>
        <p class="message message-erreur"><?= $erreur ?></p>
    <?php endif; ?>

    <div class="champ">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
    </div>
    <div class="champ">
        <label for="mdp">Mot de passe</label>
        <input type="password" id="mdp" name="mdp" required>
    </div>
    <button class="bouton">Se connecter</button>
</form>

<?php require __DIR__ . '/inc/footer.php'; ?>
