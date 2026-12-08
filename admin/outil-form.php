<?php
// ajouter un outil ou modifier un outil existant
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$id = (int) ($_GET['id'] ?? 0);
$modification = $id > 0;
$categories = requete($pdo, 'SELECT id, nom FROM categories ORDER BY nom')->fetchAll();

// En modification : l'outil tel qu'il est dans la base
$outil = ['nom' => '', 'description' => '', 'categorie_id' => 0, 'photo' => ''];
if ($modification) {
    $outil = requete($pdo, 'SELECT * FROM outils WHERE id = :id', ['id' => $id])->fetch();
    if (!$outil) {
        rediriger('outils.php', "Cet outil n’existe pas.", 'erreur');
    }
}

// Les valeurs du formulaire : celles envoyées, sinon celles de la base
$nom = trim($_POST['nom'] ?? $outil['nom']);
$description = trim($_POST['description'] ?? $outil['description']);
$categorieId = (int) ($_POST['categorie'] ?? $outil['categorie_id']);
$numero = trim($_POST['numero'] ?? '');
$etat = $_POST['etat'] ?? 'bon';
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $photo = $_FILES['photo'] ?? null;
    $photoEnvoyee = $photo !== null && $photo['error'] !== UPLOAD_ERR_NO_FILE;

    if ($nom === '' || mb_strlen($nom) > 100) {
        $erreurs['nom'] = "Le nom est obligatoire (100 caractères au plus).";
    }
    if ($description === '') {
        $erreurs['description'] = "La description est obligatoire.";
    }
    if (!in_array($categorieId, array_column($categories, 'id'))) {
        $erreurs['categorie'] = "Choisissez une catégorie.";
    }
    // la photo est obligatoire à l'ajout, facultative en modification
    $erreurPhoto = $photoEnvoyee ? verifierPhoto($photo) : '';
    if ($erreurPhoto !== '') {
        $erreurs['photo'] = $erreurPhoto;
    } elseif (!$photoEnvoyee && !$modification) {
        $erreurs['photo'] = "Ajoutez une vraie photo de l’outil.";
    }
    // À l'ajout : le premier exemplaire, son numéro d'inventaire et son état
    $erreurNumero = $modification ? '' : verifierNumero($pdo, $numero);
    if ($erreurNumero !== '') {
        $erreurs['numero'] = $erreurNumero;
    }
    if (!$modification && !in_array($etat, array_keys(ETATS))) {
        $erreurs['etat'] = "Choisissez l’état de l’exemplaire.";
    }

    if (empty($erreurs)) {
        // La photo n'est enregistrée qu'une fois tout vérifié
        $valeurs = [
            'nom' => $nom,
            'description' => $description,
            'categorie' => $categorieId,
            'photo' => $photoEnvoyee ? enregistrerPhoto($photo) : $outil['photo'],
        ];
        if ($modification) {
            $valeurs['id'] = $id;
            requete($pdo, 'UPDATE outils SET nom = :nom, description = :description,
                           categorie_id = :categorie, photo = :photo WHERE id = :id', $valeurs);
            rediriger('outils.php', "L’outil « $nom » est modifié.");
        }
        requete($pdo, 'INSERT INTO outils (nom, description, categorie_id, photo)
                       VALUES (:nom, :description, :categorie, :photo)', $valeurs);
        requete($pdo, 'INSERT INTO exemplaires (numero_inventaire, outil_id, etat) VALUES (:numero, :outil, :etat)',
            ['numero' => $numero, 'outil' => $pdo->lastInsertId(), 'etat' => $etat]);
        rediriger('outils.php', "Outil ajouté : « $nom » ($numero) apparaît dans le catalogue.");
    }
}

$titre = $modification ? 'Modifier un outil' : 'Ajouter un outil';
$menuActif = 'outils.php';
require __DIR__ . '/../inc/header.php';
?>

<h1><?= $titre ?></h1>

<?php if (!empty($erreurs)): ?>
    <p class="message message-erreur">L’outil n’a pas été enregistré : corrigez les champs en rouge.</p>
<?php endif; ?>

<!-- obligatoire pour envoyer un fichier -->
<form class="formulaire" method="post" enctype="multipart/form-data">
    <div class="<?= classeChamp($erreurs, 'nom') ?>">
        <label for="nom">Nom de l’outil</label>
        <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" maxlength="100" required>
        <?= messageErreur($erreurs, 'nom') ?>
    </div>

    <div class="<?= classeChamp($erreurs, 'categorie') ?>">
        <label for="categorie">Catégorie</label>
        <select id="categorie" name="categorie">
            <option value="0">Choisir…</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (int) $c['id'] === $categorieId ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= messageErreur($erreurs, 'categorie') ?>
    </div>

    <div class="<?= classeChamp($erreurs, 'description') ?>">
        <label for="description">Description</label>
        <textarea id="description" name="description"><?= e($description) ?></textarea>
        <?= messageErreur($erreurs, 'description') ?>
    </div>

    <div class="<?= classeChamp($erreurs, 'photo') ?>">
        <label for="photo">
            <?= $modification ? 'Remplacer la photo (facultatif)' : 'Photo de l’outil' ?>
            <span class="gris">· une vraie photo de nos outils, JPG, PNG ou WebP, 2 Mo maximum</span>
        </label>
        <?php if ($modification && $outil['photo'] !== null && $outil['photo'] !== ''): ?>
            <p class="gris petit">Photo actuelle : <?= e($outil['photo']) ?></p>
        <?php endif; ?>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
        <?= messageErreur($erreurs, 'photo') ?>
    </div>

    <?php if (!$modification): ?>
        <h2>Premier exemplaire</h2>
        <div class="deux-colonnes">
            <div class="<?= classeChamp($erreurs, 'numero') ?>">
                <label for="numero">N° d’inventaire</label>
                <input type="text" id="numero" name="numero" value="<?= e($numero) ?>" maxlength="20" placeholder="ex. : SCI-03" required>
                <?= messageErreur($erreurs, 'numero') ?>
            </div>
            <?= champEtat($etat, $erreurs) ?>
        </div>
    <?php endif; ?>

    <div class="actions">
        <button class="bouton bouton-orange"><?= $modification ? 'Enregistrer' : 'Ajouter au catalogue' ?></button>
        <a href="outils.php">Annuler</a>
    </div>
</form>

<?php require __DIR__ . '/../inc/footer.php'; ?>
