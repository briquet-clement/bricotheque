<?php
// gérer les emprunts et repérer les retards
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

// Les actions, toujours en POST (jamais par un simple lien)
// Chaque UPDATE vérifie le statut de départ : une action ne compte qu'une fois
// Lot 2 (L3) : le retour d'un outil se fait maintenant sur la page retour.php (état des lieux)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'valider') {
        // Le membre récupère l'outil à la permanence : en_attente - en_cours
        $sql = "UPDATE emprunts SET statut = 'en_cours' WHERE id = :id AND statut = 'en_attente'";
        $message = "Remise validée : l’emprunt est en cours.";
    } else {
        // Une demande qui ne peut pas être honorée : en_attente - annule
        $sql = "UPDATE emprunts SET statut = 'annule' WHERE id = :id AND statut = 'en_attente'";
        $message = "Demande annulée.";
    }

    if (requete($pdo, $sql, ['id' => (int) ($_POST['emprunt'] ?? 0)])->rowCount() === 1) {
        rediriger('emprunts.php', $message);
    }
    rediriger('emprunts.php', "Action impossible : le statut de cet emprunt a déjà changé.", 'erreur');
}

// Toutes les réservations et tous les emprunts
// LEFT JOIN membres : nous conservons également les emprunts associés à un compte supprimé
$tous = requete($pdo,
    'SELECT emprunts.*, membres.pseudo, outils.nom AS outil, exemplaires.numero_inventaire
     FROM emprunts
         LEFT JOIN membres ON emprunts.membre_id = membres.id
     JOIN exemplaires ON emprunts.exemplaire_id = exemplaires.id
     JOIN outils ON exemplaires.outil_id = outils.id
     ORDER BY emprunts.date_debut DESC'
)->fetchAll();

// On range chaque emprunt dans sa liste. Les retards sortent du lot.
$listes = ['En retard' => [], 'Demandes à valider' => [], 'En cours' => [], 'Historique (rendus et annulés)' => []];
foreach ($tous as $emp) {
    if (joursDeRetard($emp) > 0) {
        $listes['En retard'][] = $emp;
    } elseif ($emp['statut'] === 'en_attente') {
        $listes['Demandes à valider'][] = $emp;
    } elseif ($emp['statut'] === 'en_cours') {
        $listes['En cours'][] = $emp;
    } else {
        $listes['Historique (rendus et annulés)'][] = $emp;
    }
}
// Les retards : le plus en retard en premier. Les demandes : la plus proche en premier.
usort($listes['En retard'], fn($a, $b) => $a['date_retour_prevue'] <=> $b['date_retour_prevue']);
usort($listes['Demandes à valider'], fn($a, $b) => $a['date_debut'] <=> $b['date_debut']);

// Les boutons proposés selon le statut : action => texte du bouton
$boutons = [
    'en_attente' => ['valider' => 'Valider la remise', 'refuser' => 'Annuler'],
];

$titre = 'Emprunts et retards';
require __DIR__ . '/../inc/header.php';
?>

<h1>Réservations et emprunts</h1>

<div class="compteurs">
    <div class="compteur"><span class="gris">Demandes à valider</span><strong><?= count($listes['Demandes à valider']) ?></strong></div>
    <div class="compteur"><span class="gris">En cours</span><strong><?= count($listes['En cours']) + count($listes['En retard']) ?></strong></div>
    <div class="compteur compteur-retard"><span>En retard</span><strong><?= count($listes['En retard']) ?></strong></div>
</div>

<?php foreach ($listes as $titreListe => $liste): ?>
    <h2><?= $titreListe ?> <span class="gris petit">(<?= count($liste) ?>)</span></h2>
    <?php if (count($liste) === 0): ?>
        <p class="gris">Rien pour l’instant.</p>
    <?php else: ?>
    <div class="tableau-boite">
        <table>
            <tr><th>Membre</th><th>Outil</th><th>Retrait → retour</th><th>Statut</th><th>Action</th></tr>
            <?php foreach ($liste as $emp): ?>
                <tr class="<?= joursDeRetard($emp) > 0 ? 'ligne-retard' : '' ?>">
                    <td><strong><?= e($emp['pseudo'] ?? 'Compte supprimé') ?></strong></td>
                    <td><?= e($emp['outil']) ?> <span class="gris petit"><?= e($emp['numero_inventaire']) ?></span></td>
                    <td>
                        <?= formaterDate($emp['date_debut']) ?> → <?= formaterDate($emp['date_retour_prevue']) ?>
                        <?php if ($emp['date_retour_reelle'] !== null): ?>
                            <span class="gris petit">rendu le <?= formaterDate($emp['date_retour_reelle']) ?></span>
                        <?php endif; ?>
                        <?php if ($emp['etat_retour'] !== null): ?>
                            <!-- Lot 2 (L3) : le constat fait au retour -->
                            <span class="petit"><?= badgeConstat($emp['etat_retour']) ?> <?= e($emp['commentaire_retour']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= badgeStatut($emp) ?></td>
                    <td>
                        <div class="actions">
                            <?php foreach ($boutons[$emp['statut']] ?? [] as $action => $texte): ?>
                                <form method="post">
                                    <input type="hidden" name="emprunt" value="<?= $emp['id'] ?>">
                                    <button class="bouton bouton-<?= $action ?>" name="action" value="<?= $action ?>"><?= $texte ?></button>
                                </form>
                            <?php endforeach; ?>
                            <?php if ($emp['statut'] === 'en_cours'): ?>
                                <!-- Lot 2 (L3) : ce lien affiche seulement l'état des lieux, le retour se valide en POST -->
                                <a class="bouton bouton-retour" href="retour.php?id=<?= $emp['id'] ?>">Enregistrer le retour</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php require __DIR__ . '/../inc/footer.php'; ?>
