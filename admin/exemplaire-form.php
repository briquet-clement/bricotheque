<?php
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$id = (int) ($_GET['id'] ?? 0);
$modification = $id > 0;

// En modification : l'exemplaire tel qu'il est dans la base
$exemplaire = ['outil_id' => (int) ($_GET['outil'] ?? 0), 'numero_inventaire' => '', 'etat' => 'bon'];
if ($modification) {
    $exemplaire = requete($pdo, 'SELECT * FROM exemplaires WHERE id = :id AND retire = 0', ['id' => $id])->fetch();
    if (!$exemplaire) {
        rediriger('outils.php', "Cet exemplaire n’existe pas.", 'erreur');
    }
}

$outil = requete($pdo, 'SELECT id, nom FROM outils WHERE id = :id', ['id' => $exemplaire['outil_id']])->fetch();
if (!$outil) {
    rediriger('outils.php', "Cet outil n’existe pas.", 'erreur');
}

$numero = $modification ? $exemplaire['numero_inventaire'] : trim($_POST['numero'] ?? '');
$etat = $_POST['etat'] ?? $exemplaire['etat'];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($etat, array_keys(ETATS))) {
        $erreurs['etat'] = "Choisissez l’état de l’exemplaire.";
    }
    $erreurNumero = $modification ? '' : verifierNumero($pdo, $numero);
    if ($erreurNumero !== '') {
        $erreurs['numero'] = $erreurNumero;
    }

    if (empty($erreurs)) {
        if ($modification) {
            requete($pdo, 'UPDATE exemplaires SET etat = :etat WHERE id = :id', ['etat' => $etat, 'id' => $id]);
            rediriger('outils.php', "L’état de $numero est mis à jour.");
        }
        requete($pdo, 'INSERT INTO exemplaires (numero_inventaire, outil_id, etat) VALUES (:numero, :outil, :etat)',
            ['numero' => $numero, 'outil' => $outil['id'], 'etat' => $etat]);
        rediriger('outils.php', "Exemplaire $numero ajouté.");
    }
}

$titre = $modification ? 'État d’un exemplaire' : 'Ajouter un exemplaire';
$menuActif = 'outils.php';
require __DIR__ . '/../inc/header.php';
?>

<h1><?= $titre ?></h1>
<p class="gris">Outil : <strong><?= e($outil['nom']) ?></strong></p>

<form class="formulaire formulaire-etroit" method="post">
    <div class="<?= classeChamp($erreurs, 'numero') ?>">
        <label for="numero">N° d’inventaire</label>
        <?php if ($modification): ?>
            <strong><?= e($numero) ?></strong>
        <?php else: ?>
            <input type="text" id="numero" name="numero" value="<?= e($numero) ?>" maxlength="20" required>
            <?= messageErreur($erreurs, 'numero') ?>
        <?php endif; ?>
    </div>
    <?= champEtat($etat, $erreurs) ?>
    <div class="actions">
        <button class="bouton bouton-orange">Enregistrer</button>
        <a href="outils.php">Annuler</a>
    </div>
</form>

<?php require __DIR__ . '/../inc/footer.php'; ?>
