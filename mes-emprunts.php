<?php
// suivre ses emprunts et annuler une demande
require __DIR__ . '/inc/init.php';
reserveAuxMembres();

$membreId = $_SESSION['membre']['id'];
// annuler une demande, en POST
// Seulement si la demande est à ce membre ET encore en attente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $annulation = requete($pdo,
        "UPDATE emprunts SET statut = 'annule' WHERE id = :id AND membre_id = :membre AND statut = 'en_attente'",
        ['id' => (int) ($_POST['emprunt'] ?? 0), 'membre' => $membreId]
    );
    if ($annulation->rowCount() === 1) {
        rediriger('mes-emprunts.php', "Votre demande a bien été annulée.");
    }
    rediriger('mes-emprunts.php', "Cette demande ne peut plus être annulée.", 'erreur');
}
// Tous ses emprunts, les plus récents en premier
$emprunts = requete($pdo,
    'SELECT emprunts.*, outils.id AS outil_id, outils.nom AS outil,
            exemplaires.numero_inventaire, avis.id AS avis_id
     FROM emprunts
     JOIN exemplaires ON emprunts.exemplaire_id = exemplaires.id
     JOIN outils ON exemplaires.outil_id = outils.id
     LEFT JOIN avis ON avis.emprunt_id = emprunts.id
     WHERE emprunts.membre_id = :membre
     ORDER BY emprunts.date_demande DESC',
    ['membre' => $membreId]
)->fetchAll();

$enCours = 0;
foreach ($emprunts as $emp) {
    if ($emp['statut'] === 'en_attente' || $emp['statut'] === 'en_cours') {
        $enCours++;
    }
}
$prochainePermanence = array_keys(prochainesPermanences(7))[0];
// Lot 2 (L1) : l'état de la cotisation de l'année
$cotisation = cotisationDeLAnnee($pdo, $membreId);

$titre = 'Mes emprunts';
require __DIR__ . '/inc/header.php';
?>

<div class="barre-catalogue">
    <div>
        <h1>Mes emprunts</h1>
        <p class="gris"><?= $enCours ?> / <?= MAX_EMPRUNTS_EN_COURS ?> réservations ou emprunts en cours</p>
    </div>
    <a class="bouton" href="catalogue.php">Réserver un outil</a>
</div>

<?php if ($cotisation): ?>
    <p class="message message-ok">
        Cotisation <?= date('Y') ?> : à jour, payée le <?= formaterDateLongue($cotisation['date_paiement']) ?>
        (<?= MOYENS_PAIEMENT[$cotisation['moyen']] ?>).
    </p>
<?php else: ?>
    <p class="message message-erreur">
        Cotisation <?= date('Y') ?> : non réglée. Payez-la au local pendant une permanence
        (<?= MONTANT_COTISATION ?> €, espèces ou chèque) pour pouvoir réserver.
    </p>
<?php endif; ?>

<?php foreach ($emprunts as $emp): ?>
    <?php if (joursDeRetard($emp) > 0): ?>
        <p class="message message-erreur">
            <strong><?= e($emp['outil']) ?> (<?= e($emp['numero_inventaire']) ?>) devait être rendu le <?= formaterDateLongue($emp['date_retour_prevue']) ?>.</strong>
            Merci de le rapporter à la prochaine permanence, <?= formaterDateLongue($prochainePermanence) ?>.
            Les nouvelles réservations sont suspendues jusqu’à son retour.
        </p>
    <?php endif; ?>
<?php endforeach; ?>

<?php if (count($emprunts) === 0): ?>
    <p class="message message-info">Vous n’avez encore rien emprunté. <a href="catalogue.php">Découvrir le catalogue</a></p>
<?php else: ?>
    <div class="tableau-boite">
        <table>
            <tr><th>Outil</th><th>Demandé le</th><th>Retrait → retour</th><th>Rendu le</th><th>Statut</th><th>Action</th></tr>
            <?php foreach ($emprunts as $emp): ?>
                <tr class="<?= joursDeRetard($emp) > 0 ? 'ligne-retard' : '' ?>">
                    <td>
                        <a href="outil.php?id=<?= $emp['outil_id'] ?>"><?= e($emp['outil']) ?></a>
                        <span class="gris petit"><?= e($emp['numero_inventaire']) ?></span>
                    </td>
                    <td><?= date('d/m/Y', strtotime($emp['date_demande'])) ?></td>
                    <td><?= formaterDate($emp['date_debut']) ?> → <?= formaterDate($emp['date_retour_prevue']) ?></td>
                    <td><?= formaterDate($emp['date_retour_reelle']) ?></td>
                    <td><?= badgeStatut($emp) ?></td>
                    <td>
                        <?php if ($emp['statut'] === 'en_attente'): ?>
                            <form method="post">
                                <input type="hidden" name="emprunt" value="<?= $emp['id'] ?>">
                                <button class="bouton bouton-danger">Annuler</button>
                            </form>
                        <?php elseif ($emp['statut'] === 'rendu' && $emp['avis_id'] === null): ?>
                            <a href="avis.php?emprunt=<?= $emp['id'] ?>">Laisser un avis</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>

<p class="gris petit">Les outils se retirent et se rendent au local pendant les permanences : <?= HORAIRES ?>.</p>

<?php require __DIR__ . '/inc/footer.php'; ?>
