<?php
// la liste des outils et de leurs exemplaires
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

// Chaque exemplaire, et s'il est sorti en ce moment (un emprunt en cours)
$exemplaires = requete($pdo,
    "SELECT exemplaires.*, outils.nom AS outil, categories.nom AS categorie, emprunts.id AS emprunt_en_cours
     FROM exemplaires
     JOIN outils ON exemplaires.outil_id = outils.id
     JOIN categories ON outils.categorie_id = categories.id
     LEFT JOIN emprunts ON emprunts.exemplaire_id = exemplaires.id AND emprunts.statut = 'en_cours'
     ORDER BY exemplaires.retire, categories.nom, outils.nom, exemplaires.numero_inventaire"
)->fetchAll();

$titre = 'Outils et exemplaires';
require __DIR__ . '/../inc/header.php';
?>

<div class="barre-catalogue">
    <h1>Outils et exemplaires</h1>
    <a class="bouton bouton-orange" href="outil-form.php">+ Ajouter un outil</a>
</div>
<p class="gris">Pour un outil qu’on possède déjà (une 4e perceuse…), utilisez « + Exemplaire » sur sa ligne.</p>

<div class="tableau-boite">
    <table>
        <tr><th>N°</th><th>Outil</th><th>État</th><th>Disponibilité</th><th>Actions</th></tr>
        <?php foreach ($exemplaires as $ex): ?>
            <tr>
                <td><strong><?= e($ex['numero_inventaire']) ?></strong></td>
                <td><?= e($ex['outil']) ?> <span class="gris petit"><?= e($ex['categorie']) ?></span></td>
                <td><?= badgeEtat($ex['etat']) ?></td>
                <?php if ($ex['retire']): ?>
                    <td><span class="badge badge-annule">Retiré</span></td>
                    <td></td>
                <?php else: ?>
                    <td><?= $ex['emprunt_en_cours'] ? '<span class="badge badge-pris">Emprunté</span>' : '<span class="badge badge-dispo">Disponible</span>' ?></td>
                    <td>
                        <div class="actions">
                            <a href="outil-form.php?id=<?= $ex['outil_id'] ?>">Modifier l’outil</a>
                            <a href="exemplaire-form.php?id=<?= $ex['id'] ?>">État</a>
                            <a href="exemplaire-form.php?outil=<?= $ex['outil_id'] ?>">+ Exemplaire</a>
                            <?php if (!$ex['emprunt_en_cours']): ?>
                                <a class="bouton bouton-danger" href="retirer.php?id=<?= $ex['id'] ?>">Retirer</a>
                            <?php endif; ?>
                        </div>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require __DIR__ . '/../inc/footer.php'; ?>
