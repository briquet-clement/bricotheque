<?php
// retirer un exemplaire du catalogue
// Le lien affiche seulement une page de confirmation (sans JavaScript) ;
// le retrait se fait avec le formulaire, en POST.
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$id = (int) ($_GET['id'] ?? 0);

$exemplaire = requete($pdo,
    'SELECT exemplaires.*, outils.nom AS outil
     FROM exemplaires JOIN outils ON exemplaires.outil_id = outils.id
     WHERE exemplaires.id = :id AND exemplaires.retire = 0',
    ['id' => $id]
)->fetch();
if (!$exemplaire) {
    rediriger('outils.php', "Cet exemplaire n’existe pas ou a déjà été retiré.", 'erreur');
}

// Un exemplaire en cours d'emprunt ne peut pas être retiré.
// Les demandes en attente, elles, seront annulées.
$sql = 'SELECT COUNT(*) FROM emprunts WHERE exemplaire_id = :id AND statut = :statut';
$estEmprunte = requete($pdo, $sql, ['id' => $id, 'statut' => 'en_cours'])->fetchColumn() > 0;
$nbEnAttente = requete($pdo, $sql, ['id' => $id, 'statut' => 'en_attente'])->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($estEmprunte) {
        rediriger('outils.php', "Impossible : cet exemplaire est en cours d’emprunt.", 'erreur');
    }
    // Pas de DELETE, l'historique des emprunts est conservé
    requete($pdo, 'UPDATE exemplaires SET retire = 1 WHERE id = :id', ['id' => $id]);
    requete($pdo, "UPDATE emprunts SET statut = 'annule' WHERE exemplaire_id = :id AND statut = 'en_attente'", ['id' => $id]);
    rediriger('outils.php', "L’exemplaire " . $exemplaire['numero_inventaire'] . " est retiré du catalogue.");
}

$titre = 'Retirer un exemplaire';
$menuActif = 'outils.php';
require __DIR__ . '/../inc/header.php';
?>

<h1>Retirer un exemplaire</h1>

<div class="formulaire formulaire-etroit">
    <p><strong><?= e($exemplaire['outil']) ?></strong> · <?= e($exemplaire['numero_inventaire']) ?> · <?= badgeEtat($exemplaire['etat']) ?></p>

    <?php if ($estEmprunte): ?>
        <p class="message message-erreur">Cet exemplaire est en cours d’emprunt : il ne peut pas être retiré avant son retour.</p>
        <a href="outils.php">Retour à la liste</a>
    <?php else: ?>
        <p>Il n’apparaîtra plus dans le catalogue. Son historique d’emprunts est conservé.</p>
        <?php if ($nbEnAttente > 0): ?>
            <p class="message message-erreur"><?= $nbEnAttente ?> demande(s) en attente sur cet exemplaire seront annulées.</p>
        <?php endif; ?>
        <form method="post" class="actions">
            <button class="bouton bouton-danger">Oui, retirer cet exemplaire</button>
            <a href="outils.php">Non, revenir à la liste</a>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../inc/footer.php'; ?>
