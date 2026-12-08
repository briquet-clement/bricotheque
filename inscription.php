<?php
// créer un compt
require __DIR__ . '/inc/init.php';

if (isset($_SESSION['membre'])) {
    rediriger('index.php');   // déjà connecté : rien à faire ici
}

$erreurs = [];
$pseudo = trim($_POST['pseudo'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mdp = $_POST['mdp'] ?? '';
    // pseudo et e-mail valides et uniques, mot de passe solide
    $erreurs = verifierCompte($pdo, $pseudo, $email);
    if (!motDePasseValide($mdp)) {
        $erreurs['mdp'] = "8 caractères minimum, dont au moins un chiffre.";
    } elseif ($mdp !== ($_POST['mdp2'] ?? '')) {
        $erreurs['mdp2'] = "Les deux mots de passe ne sont pas identiques.";
    }

    if (empty($erreurs)) {
        // Le mot de passe n'est jamais enregistré en clair.
        // est_benevole vaut 0 par défaut : on ne devient pas bénévole en s'inscrivant.
        requete($pdo,
            'INSERT INTO membres (pseudo, email, mot_de_passe) VALUES (:pseudo, :email, :mdp)',
            ['pseudo' => $pseudo, 'email' => $email, 'mdp' => password_hash($mdp, PASSWORD_DEFAULT)]
        );
        // On connecte directement le nouveau membre
        session_regenerate_id(true);
        $_SESSION['membre'] = ['id' => $pdo->lastInsertId()];
        rediriger('catalogue.php', "Bienvenue $pseudo ! Votre compte est créé. Pour réserver, réglez votre cotisation au local.");
    }
}

$titre = 'Créer un compte';
require __DIR__ . '/inc/header.php';
?>

<form class="formulaire formulaire-etroit" method="post">
    <h1>Créer un compte</h1>
    <p class="gris">Votre compte vous permet de réserver une fois votre cotisation réglée. Déjà membre ? <a href="connexion.php">Connectez-vous</a>.</p>

    <?php if (!empty($erreurs)): ?>
        <p class="message message-erreur">Le compte n’a pas été créé : corrigez les champs en rouge. Vos informations ont été conservées.</p>
    <?php endif; ?>

    <div class="<?= classeChamp($erreurs, 'pseudo') ?>">
        <label for="pseudo">Pseudo</label>
        <input type="text" id="pseudo" name="pseudo" value="<?= e($pseudo) ?>" maxlength="30" required>
        <?= messageErreur($erreurs, 'pseudo') ?>
    </div>
    <div class="<?= classeChamp($erreurs, 'email') ?>">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
        <?= messageErreur($erreurs, 'email') ?>
    </div>
    <p class="gris petit">Mot de passe : 8 caractères minimum, dont au moins un chiffre.</p>
    <div class="deux-colonnes">
        <div class="<?= classeChamp($erreurs, 'mdp') ?>">
            <label for="mdp">Mot de passe</label>
            <input type="password" id="mdp" name="mdp" required>
            <?= messageErreur($erreurs, 'mdp') ?>
        </div>
        <div class="<?= classeChamp($erreurs, 'mdp2') ?>">
            <label for="mdp2">Confirmer le mot de passe</label>
            <input type="password" id="mdp2" name="mdp2" required>
            <?= messageErreur($erreurs, 'mdp2') ?>
        </div>
    </div>

    <p class="message message-info petit">
        <strong>Adhésion : 15 € par an</strong>, à régler au local pendant une permanence,
        en espèces ou par chèque. Aucun paiement en ligne. Vous pourrez réserver dès qu’un bénévole l’aura enregistrée.
    </p>
    <button class="bouton bouton-orange">Créer mon compte</button>
</form>

<?php require __DIR__ . '/inc/footer.php'; ?>
