<?php
// Lot 2 (L4) : la liste des ateliers et leurs inscrits, côté bénévoles
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$maintenant = date('Y-m-d H:i:s');

// Les prochains ateliers (le plus proche en premier), puis les ateliers passés (le plus récent en premier)
$sections = [
    'À venir' => requete($pdo, 'SELECT * FROM ateliers WHERE date_atelier >= :maintenant ORDER BY date_atelier',
        ['maintenant' => $maintenant])->fetchAll(),
    'Passés' => requete($pdo, 'SELECT * FROM ateliers WHERE date_atelier < :maintenant ORDER BY date_atelier DESC',
        ['maintenant' => $maintenant])->fetchAll(),
];

// Tous les inscrits, rangés atelier par atelier (comme les périodes dans outil.php)
$lignes = requete($pdo,
    'SELECT inscriptions_ateliers.atelier_id, inscriptions_ateliers.date_inscription, membres.pseudo, membres.email
     FROM inscriptions_ateliers JOIN membres ON inscriptions_ateliers.membre_id = membres.id
     ORDER BY inscriptions_ateliers.date_inscription'
)->fetchAll();
$inscrits = [];   // atelier_id => ses inscrits
foreach ($lignes as $l) {
    $inscrits[$l['atelier_id']][] = $l;
}

$titre = 'Ateliers';
require __DIR__ . '/../inc/header.php';
?>

<div class="barre-catalogue">
    <h1>Ateliers</h1>
    <a class="bouton bouton-orange" href="atelier-form.php">+ Créer un atelier</a>
</div>

<?php foreach ($sections as $titreSection => $ateliers): ?>
    <h2><?= $titreSection ?> <span class="gris petit">(<?= count($ateliers) ?>)</span></h2>
    <?php if (count($ateliers) === 0): ?>
        <p class="gris">Aucun atelier.</p>
    <?php else: ?>
    <div class="tableau-boite">
        <table>
            <tr><th>Atelier</th><th>Date</th><th>Places</th><th>Inscrits</th><th>Action</th></tr>
            <?php foreach ($ateliers as $a): ?>
                <?php $liste = $inscrits[$a['id']] ?? []; ?>
                <tr>
                    <td>
                        <strong><?= e($a['titre']) ?></strong>
                        <?php if ($titreSection === 'À venir' && count($liste) >= $a['nb_places']): ?>
                            <span class="badge badge-retard">Complet</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= formaterDate($a['date_atelier']) ?> à <?= date('G \h i', strtotime($a['date_atelier'])) ?>
                        <span class="gris petit"><?= formaterDuree((int) $a['duree']) ?></span>
                    </td>
                    <td><?= count($liste) ?> / <?= $a['nb_places'] ?></td>
                    <td>
                        <?php if (count($liste) === 0): ?>
                            <span class="gris">Personne pour l’instant</span>
                        <?php endif; ?>
                        <?php foreach ($liste as $i): ?>
                            <span class="petit"><strong><?= e($i['pseudo']) ?></strong> · <?= e($i['email']) ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td><a href="atelier-form.php?id=<?= $a['id'] ?>">Modifier</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php require __DIR__ . '/../inc/footer.php'; ?>
