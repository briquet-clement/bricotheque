<?php
// gérer le compte d'un membre (ADMIN seulement)
require __DIR__ . '/../inc/init.php';
reserveAuxAdmins();

// charges dans l'élément géré
$id = (int) ($_GET['id'] ?? 0);
$membre = requete($pdo,
    'SELECT id, pseudo, email, date_inscription, est_benevole, est_admin FROM membres WHERE id = :id',
    ['id' => $id]
)->fetch();
if (!$membre) {
    rediriger('membres.php', "Ce compte n’existe pas.", 'erreur');
}

// Les comptes admin (le sien compris) ne se gèrent pas depuis le site :
// on ne peut pas retirer ses propres droits ou supprimer le dernier admin
if ($membre['est_admin']) {
    rediriger('membres.php', "Un compte administrateur se gère directement dans la base.", 'erreur');
}

// Le nombre d'emprunts en cours : un compte avec un outil sorti ne peut pas être supprimé
$sql = "SELECT COUNT(*) FROM emprunts WHERE membre_id = :id AND statut = 'en_cours'";
$nbEnCours = requete($pdo, $sql, ['id' => $id])->fetchColumn();
// Le nombre total de prêts, affiché sous le nom d'utilisateur
$nbEmprunts = requete($pdo, 'SELECT COUNT(*) FROM emprunts WHERE membre_id = :id', ['id' => $id])->fetchColumn();

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'role') {
        // Change le role: un benevole redevient simple membre, un membre devient benevole
        $nouveauRole = $membre['est_benevole'] ? 0 : 1;
        requete($pdo, 'UPDATE membres SET est_benevole = :role WHERE id = :id', ['role' => $nouveauRole, 'id' => $id]);
        rediriger('compte.php?id=' . $id, $nouveauRole
            ? $membre['pseudo'] . " est maintenant bénévole."
            : $membre['pseudo'] . " n’est plus bénévole.");
    }

    if ($action === 'mdp') {
        // la même règle qu'à l'inscription. Le compte est aussi débloqué.
        $nouveau = $_POST['nouveau'] ?? '';
        if (!motDePasseValide($nouveau)) {
            $erreurs['nouveau'] = "8 caractères minimum, dont au moins un chiffre.";
        } else {
            requete($pdo,
                'UPDATE membres SET mot_de_passe = :mdp, tentatives = 0, bloque_jusqua = NULL WHERE id = :id',
                ['mdp' => password_hash($nouveau, PASSWORD_DEFAULT), 'id' => $id]
            );
            rediriger('compte.php?id=' . $id, "Nouveau mot de passe enregistré : donnez-le à " . $membre['pseudo'] . " à la permanence.");
        }
    }

    if ($action === 'supprimer') {
        if ($nbEnCours > 0) {
            $erreurs['supprimer'] = "Impossible : ce membre a encore un outil à rendre.";
        } elseif (!isset($_POST['confirmer'])) {
            $erreurs['supprimer'] = "Cochez la case pour confirmer la suppression.";
        } else {
            // Ses demandes en attente sont annulées. Ses emprunts passés resten dans l'historique, sans membre
            requete($pdo, "UPDATE emprunts SET statut = 'annule' WHERE membre_id = :id AND statut = 'en_attente'", ['id' => $id]);
            requete($pdo, 'DELETE FROM membres WHERE id = :id', ['id' => $id]);
            rediriger('membres.php', "Le compte de " . $membre['pseudo'] . " est supprimé. Son historique d’emprunts est conservé.");
        }
    }
}
$titre = 'Compte de ' . $membre['pseudo'];
$menuActif = 'membres.php';
require __DIR__ . '/../inc/header.php';
?>

<p class="petit"><a href="membres.php">Membres</a> / <?= e($membre['pseudo']) ?></p>
<h1><?= e($membre['pseudo']) ?> <?= badgeRole($membre) ?></h1>
<p class="gris">
    <?= e($membre['email']) ?> · inscrit le <?= date('d/m/Y', strtotime($membre['date_inscription'])) ?>
    · <?= $nbEmprunts ?> emprunt(s)
</p>

<div class="reglages">
    <!-- Le rôle -->
    <form class="ligne-reglage" method="post">
        <div>
            <h2>Rôle</h2>
            <?php if ($membre['est_benevole']): ?>
                <p>Bénévole : gère les outils, les réservations et les retours.</p>
            <?php else: ?>
                <p>Membre : peut réserver des outils.</p>
            <?php endif; ?>
        </div>
        <?php if ($membre['est_benevole']): ?>
            <button class="bouton bouton-danger" name="action" value="role">Retirer le rôle de bénévole</button>
        <?php else: ?>
            <button class="bouton" name="action" value="role">Nommer bénévole</button>
        <?php endif; ?>
    </form>

    <!-- Le mot de passe -->
    <form class="ligne-reglage" method="post">
        <div>
            <h2>Mot de passe</h2>
            <p>Pour un membre qui l’a oublié. 8 caractères minimum, dont un chiffre.</p>
        </div>
        <div class="<?= classeChamp($erreurs, 'nouveau') ?>">
            <div class="actions">
                <label for="nouveau" class="invisible">Nouveau mot de passe</label>
                <input type="text" id="nouveau" name="nouveau" placeholder="Nouveau mot de passe" autocomplete="off" required>
                <button class="bouton" name="action" value="mdp">Enregistrer</button>
            </div>
            <?= messageErreur($erreurs, 'nouveau') ?>
        </div>
    </form>
</div>

<!-- La suppression : à part, dans une « zone de danger -->
<form class="reglages ligne-reglage zone-danger" method="post">
    <div>
        <h2>Supprimer le compte</h2>
        <p>Ses demandes en attente seront annulées. Ses emprunts passés restent dans l’historique.</p>
    </div>
    <?php if ($nbEnCours > 0): ?>
        <p class="message message-erreur">Ce membre a <?= $nbEnCours ?> outil(s) à rendre : impossible avant le retour.</p>
    <?php else: ?>
        <div class="<?= classeChamp($erreurs, 'supprimer') ?>">
            <div class="actions">
                <label class="case"><input type="checkbox" name="confirmer" required> Je confirme</label>
                <button class="bouton bouton-rouge" name="action" value="supprimer">Supprimer le compte</button>
            </div>
            <?= messageErreur($erreurs, 'supprimer') ?>
        </div>
    <?php endif; ?>
</form>
<?php require __DIR__ . '/../inc/footer.php'; ?>
