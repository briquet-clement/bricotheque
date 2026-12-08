<?php
// modifier son pseudo, son e-mail ou son mot de passe
require __DIR__ . '/inc/init.php';
reserveAuxMembres();

$membreId = $_SESSION['membre']['id'];
$membre = requete($pdo,
        'SELECT pseudo, email, mot_de_passe, date_inscription, est_benevole, est_admin FROM membres WHERE id = :id',
        ['id' => $membreId]
)->fetch();

// Les compteurs de l'en-tête : réservations en cours, emprunts, avis
$sql = "SELECT COUNT(*) FROM emprunts WHERE membre_id = :id AND statut IN ('en_attente', 'en_cours')";
$nbEnCours = requete($pdo, $sql, ['id' => $membreId])->fetchColumn();
$nbEmprunts = requete($pdo, 'SELECT COUNT(*) FROM emprunts WHERE membre_id = :id', ['id' => $membreId])->fetchColumn();
$sql = 'SELECT COUNT(*) FROM avis JOIN emprunts ON avis.emprunt_id = emprunts.id WHERE emprunts.membre_id = :id';
$nbAvis = requete($pdo, $sql, ['id' => $membreId])->fetchColumn();

$erreurs = [];
$pseudo = trim($_POST['pseudo'] ?? $membre['pseudo']);
$email = trim($_POST['email'] ?? $membre['email']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau = $_POST['nouveau'] ?? '';
    // Verifie le pseudo et l'email: personne d'autre ne doit deja les utiliser
    $erreurs = verifierCompte($pdo, $pseudo, $email, $membreId);
    // Le nouveau mot de passe est facultatif
    if ($nouveau !== '' && !motDePasseValide($nouveau)) {
        $erreurs['nouveau'] = "8 caractères minimum, dont au moins un chiffre.";
    }
    // L'ancien mot de passe est toujours demandé
    if (!password_verify($_POST['ancien'] ?? '', $membre['mot_de_passe'])) {
        $erreurs['ancien'] = "Mot de passe actuel incorrect.";
    }

    if (empty($erreurs)) {
        $hash = $nouveau !== '' ? password_hash($nouveau, PASSWORD_DEFAULT) : $membre['mot_de_passe'];
        requete($pdo,
            'UPDATE membres SET pseudo = :pseudo, email = :email, mot_de_passe = :mdp WHERE id = :id',
            ['pseudo' => $pseudo, 'email' => $email, 'mdp' => $hash, 'id' => $membreId]
        );
        rediriger('profil.php', "Votre profil est mis à jour.");
    }
}
// Les champs, rangés en deux sections : chaque section devient une colonne
$sections = [
        'Mes informations' => [
                'pseudo' => ['texte' => 'Pseudo', 'type' => 'text', 'valeur' => $pseudo],
                'email' => ['texte' => 'Adresse e-mail', 'type' => 'email', 'valeur' => $email],
        ],
        'Mot de passe' => [
                'nouveau' => ['texte' => 'Nouveau (laisser vide pour le garder)', 'type' => 'password', 'valeur' => ''],
                'ancien' => ['texte' => 'Actuel (obligatoire pour enregistrer)', 'type' => 'password', 'valeur' => ''],
        ],
];
$titre = 'Mon profil';
require __DIR__ . '/inc/header.php';
?>

<!-- L'en-tête : qui est connecté, et ses compteurs -->
<section class="profil-entete">
    <div>
        <span class="sur-titre">Mon profil</span>
        <h1>
            <?= e($membre['pseudo']) ?>
            <?php if ($membre['est_benevole'] || $membre['est_admin']): ?>
                <?= badgeRole($membre) ?>
            <?php else: ?>
                <span class="badge badge-membre">Membre</span>
            <?php endif; ?>
        </h1>
        <p class="gris">Inscrit le <?= date('d/m/Y', strtotime($membre['date_inscription'])) ?></p>
    </div>
    <div class="profil-compteurs">
        <a class="profil-compteur" href="mes-emprunts.php"><strong><?= $nbEnCours ?> / <?= MAX_EMPRUNTS_EN_COURS ?></strong> en cours</a>
        <a class="profil-compteur" href="mes-emprunts.php"><strong><?= $nbEmprunts ?></strong> emprunt(s)</a>
        <div class="profil-compteur"><strong><?= $nbAvis ?></strong> avis</div>
    </div>
</section>

<!-- Le formulaire : les deux sections côte à côte -->
<form class="formulaire" method="post">
    <div class="profil-colonnes">
        <?php foreach ($sections as $titreSection => $champs): ?>
            <section>
                <h2><?= $titreSection ?></h2>
                <?php foreach ($champs as $nom => $champ): ?>
                    <div class="<?= classeChamp($erreurs, $nom) ?>">
                        <label for="<?= $nom ?>"><?= $champ['texte'] ?></label>
                        <input type="<?= $champ['type'] ?>" id="<?= $nom ?>" name="<?= $nom ?>" value="<?= e($champ['valeur']) ?>" <?= $nom !== 'nouveau' ? 'required' : '' ?>>
                        <?= messageErreur($erreurs, $nom) ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <div class="profil-pied">
        <span class="gris petit">Permanences : <?= HORAIRES ?></span>
        <button class="bouton">Enregistrer</button>
    </div>
</form>

<?php require __DIR__ . '/inc/footer.php'; ?>
