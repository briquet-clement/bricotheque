<?php
// laisser un avis après le retour d'un outil
require __DIR__ . '/inc/init.php';
reserveAuxMembres();

$empruntId = (int) ($_GET['emprunt'] ?? 0);
// L'emprunt doit être à ce membre, rendu, et sans avis
$emprunt = requete($pdo,
    "SELECT outils.id AS outil_id, outils.nom AS outil, avis.id AS avis_id
     FROM emprunts
     JOIN exemplaires ON emprunts.exemplaire_id = exemplaires.id
     JOIN outils ON exemplaires.outil_id = outils.id
     LEFT JOIN avis ON avis.emprunt_id = emprunts.id
     WHERE emprunts.id = :id AND emprunts.membre_id = :membre AND emprunts.statut = 'rendu'",
    ['id' => $empruntId, 'membre' => $_SESSION['membre']['id']]
)->fetch();

if (!$emprunt || $emprunt['avis_id'] !== null) {
    rediriger('mes-emprunts.php', "Vous ne pouvez pas laisser d’avis sur cet emprunt.", 'erreur');
}

$erreurs = [];
$note = (int) ($_POST['note'] ?? 5);
$commentaire = trim($_POST['commentaire'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($note < 1 || $note > 5) {
        $erreurs['note'] = "Une note de 1 à 5.";
    }
    if (mb_strlen($commentaire) < 10 || mb_strlen($commentaire) > 500) {
        $erreurs['commentaire'] = "De 10 à 500 caractères.";
    }

    if (empty($erreurs)) {
        requete($pdo,
            'INSERT INTO avis (emprunt_id, note, commentaire) VALUES (:emprunt, :note, :commentaire)',
            ['emprunt' => $empruntId, 'note' => $note, 'commentaire' => $commentaire]
        );
        rediriger('outil.php?id=' . $emprunt['outil_id'], "Merci, votre avis est publié !");
    }
}

$titre = 'Donner mon avis';
require __DIR__ . '/inc/header.php';
?>

<form class="formulaire formulaire-etroit" method="post">
    <h1>Votre avis</h1>
    <p class="gris">Sur : <strong><?= e($emprunt['outil']) ?></strong></p>

    <div class="<?= classeChamp($erreurs, 'note') ?>">
        <label for="note">Note</label>
        <select id="note" name="note">
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>" <?= $i === $note ? 'selected' : '' ?>><?= str_repeat('★', $i) . str_repeat('☆', 5 - $i) ?></option>
            <?php endfor; ?>
        </select>
        <?= messageErreur($erreurs, 'note') ?>
    </div>
    <div class="<?= classeChamp($erreurs, 'commentaire') ?>">
        <label for="commentaire">Votre commentaire</label>
        <textarea id="commentaire" name="commentaire"><?= e($commentaire) ?></textarea>
        <?= messageErreur($erreurs, 'commentaire') ?>
    </div>
    <button class="bouton bouton-orange">Publier mon avis</button>
</form>

<?php require __DIR__ . '/inc/footer.php'; ?>
