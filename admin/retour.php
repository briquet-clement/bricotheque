<?php
// Lot 2 (L3) : l'état des lieux au retour d'un outil.
// Le bouton « Enregistrer le retour » mène ici (sans JavaScript, pas de pop-up) ;
// le retour n'est enregistré qu'avec le formulaire, en POST.
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$id = (int) ($_GET['id'] ?? 0);
$aujourdhui = date('Y-m-d');

// L'emprunt doit exister et être en cours
$emprunt = requete($pdo,
    "SELECT emprunts.*, membres.pseudo, outils.nom AS outil,
            exemplaires.id AS exemplaire, exemplaires.numero_inventaire, exemplaires.etat
     FROM emprunts
         LEFT JOIN membres ON emprunts.membre_id = membres.id
     JOIN exemplaires ON emprunts.exemplaire_id = exemplaires.id
     JOIN outils ON exemplaires.outil_id = outils.id
     WHERE emprunts.id = :id AND emprunts.statut = 'en_cours'",
    ['id' => $id]
)->fetch();
if (!$emprunt) {
    rediriger('emprunts.php', "Cet emprunt n’existe pas ou n’est plus en cours.", 'erreur');
}

// Les valeurs du formulaire : celles envoyées, sinon celles par défaut
$dateRetour = $_POST['date_retour'] ?? $aujourdhui;
$constat = $_POST['constat'] ?? 'identique';
$etat = $_POST['etat'] ?? $emprunt['etat'];
$commentaire = trim($_POST['commentaire'] ?? '');
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // La date de retour : pas dans le futur, pas avant le début de l'emprunt
    if (!dateValide($dateRetour) || $dateRetour > $aujourdhui || $dateRetour < $emprunt['date_debut']) {
        $erreurs['date_retour'] = "La date de retour doit être comprise entre le "
            . formaterDateLongue($emprunt['date_debut']) . " et aujourd’hui.";
    }
    if (!isset(CONSTATS_RETOUR[$constat])) {
        $erreurs['constat'] = "Choisissez le constat.";
    }
    if (!isset(ETATS[$etat])) {
        $erreurs['etat'] = "Choisissez l’état de l’outil.";
    }
    // Un outil abîmé ou incomplet : le bénévole explique ce qui ne va pas
    if ($constat !== 'identique' && $commentaire === '') {
        $erreurs['commentaire'] = "Expliquez ce qui est abîmé ou ce qui manque.";
    }

    if (empty($erreurs)) {
        // L'emprunt passe à « rendu », avec l'état des lieux.
        // Le statut est vérifié dans le WHERE : un retour ne compte qu'une fois.
        $retour = requete($pdo,
            "UPDATE emprunts SET statut = 'rendu', date_retour_reelle = :date,
                    etat_retour = :constat, commentaire_retour = :commentaire
             WHERE id = :id AND statut = 'en_cours'",
            ['date' => $dateRetour, 'constat' => $constat,
             'commentaire' => $commentaire === '' ? null : $commentaire, 'id' => $id]
        );
        if ($retour->rowCount() !== 1) {
            rediriger('emprunts.php', "Action impossible : le statut de cet emprunt a déjà changé.", 'erreur');
        }
        // L'état de l'exemplaire est mis à jour dans le catalogue
        requete($pdo, 'UPDATE exemplaires SET etat = :etat WHERE id = :id',
            ['etat' => $etat, 'id' => $emprunt['exemplaire']]);

        rediriger('emprunts.php', "Retour enregistré : " . $emprunt['outil'] . " (" . $emprunt['numero_inventaire']
            . ") est de nouveau disponible, état « " . ETATS[$etat] . " ».");
    }
}

$titre = 'État des lieux au retour';
$menuActif = 'emprunts.php';
require __DIR__ . '/../inc/header.php';
?>

<p class="petit"><a href="emprunts.php">Emprunts et retards</a> / État des lieux</p>
<h1>État des lieux au retour</h1>

<div class="formulaire formulaire-etroit">
    <p>
        <strong><?= e($emprunt['outil']) ?></strong> · <?= e($emprunt['numero_inventaire']) ?>
        · état actuel : <?= badgeEtat($emprunt['etat']) ?>
    </p>
    <p class="gris">
        Emprunté par <strong><?= e($emprunt['pseudo'] ?? 'Compte supprimé') ?></strong>,
        du <?= formaterDate($emprunt['date_debut']) ?> au <?= formaterDate($emprunt['date_retour_prevue']) ?>
        <?= badgeStatut($emprunt) ?>
    </p>

    <?php if (!empty($erreurs)): ?>
        <p class="message message-erreur">Le retour n’a pas été enregistré : corrigez les champs en rouge.</p>
    <?php endif; ?>

    <form method="post">
        <div class="<?= classeChamp($erreurs, 'date_retour') ?>">
            <label for="date_retour">Date de retour</label>
            <input type="date" id="date_retour" name="date_retour" value="<?= e($dateRetour) ?>"
                   min="<?= $emprunt['date_debut'] ?>" max="<?= $aujourdhui ?>" required>
            <?= messageErreur($erreurs, 'date_retour') ?>
        </div>

        <fieldset class="<?= classeChamp($erreurs, 'constat') ?>">
            <legend>Constat au retour</legend>
            <div class="radios">
                <?php foreach (CONSTATS_RETOUR as $valeur => $texte): ?>
                    <label><input type="radio" name="constat" value="<?= $valeur ?>" <?= $valeur === $constat ? 'checked' : '' ?>> <?= $texte ?></label>
                <?php endforeach; ?>
            </div>
            <?= messageErreur($erreurs, 'constat') ?>
        </fieldset>

        <!-- Le nouvel état général, mis à jour dans le catalogue -->
        <?= champEtat($etat, $erreurs) ?>

        <div class="<?= classeChamp($erreurs, 'commentaire') ?>">
            <label for="commentaire">Commentaire <span class="gris">· obligatoire si l’outil est abîmé ou incomplet</span></label>
            <textarea id="commentaire" name="commentaire"><?= e($commentaire) ?></textarea>
            <?= messageErreur($erreurs, 'commentaire') ?>
        </div>

        <div class="actions">
            <button class="bouton bouton-orange">Enregistrer le retour</button>
            <a href="emprunts.php">Annuler</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../inc/footer.php'; ?>
