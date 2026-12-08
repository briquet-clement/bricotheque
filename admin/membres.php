<?php
// la liste des membres et le nombre de prêts de chacun
// Tous les bénévoles peuvent la consulter. Seul un administrateur dispose du lien « Gérer »
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$membres = requete($pdo,
    'SELECT membres.id, membres.pseudo, membres.email, membres.date_inscription,
       membres.est_benevole, membres.est_admin, membres.bloque_jusqua, COUNT(emprunts.id) AS nb_emprunts
     FROM membres LEFT JOIN emprunts ON emprunts.membre_id = membres.id
     GROUP BY membres.id
     ORDER BY nb_emprunts DESC, membres.pseudo'
)->fetchAll();

$titre = 'Membres';
require __DIR__ . '/../inc/header.php';
?>

<h1>Membres <span class="gris petit">(<?= count($membres) ?>)</span></h1>

<div class="tableau-boite">
    <table>
        <tr>
            <th>Pseudo</th><th>E-mail</th><th>Inscrit le</th><th>Emprunts</th>
            <?php if (estAdmin()): ?><th>Compte</th><?php endif; ?>
        </tr>
        <?php foreach ($membres as $m): ?>
            <tr>
                <td>
                    <strong><?= e($m['pseudo']) ?></strong>
                    <?= badgeRole($m) ?>
                    <?php if ($m['bloque_jusqua'] !== null && $m['bloque_jusqua'] > date('Y-m-d H:i:s')): ?>
                        <span class="badge badge-retard">Bloqué jusqu’à <?= date('H:i', strtotime($m['bloque_jusqua'])) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= e($m['email']) ?></td>
                <td><?= date('d/m/Y', strtotime($m['date_inscription'])) ?></td>
                <td><?= $m['nb_emprunts'] ?></td><?php if (estAdmin()): ?>
                    <td><?= $m['est_admin'] ? '' : '<a href="compte.php?id=' . $m['id'] . '">Gérer</a>' ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require __DIR__ . '/../inc/footer.php'; ?>
