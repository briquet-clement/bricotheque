<?php
// Lot 2 (L4) : créer un atelier ou modifier un atelier existant
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$id = (int) ($_GET['id'] ?? 0);
$modification = $id > 0;
$aujourdhui = date('Y-m-d');

// En modification : l'atelier tel qu'il est dans la base, et son nombre d'inscrits
$atelier = ['titre' => '', 'description' => '', 'date_atelier' => '', 'duree' => 120, 'nb_places' => 8];
$nbInscrits = 0;
if ($modification) {
    $atelier = requete($pdo, 'SELECT * FROM ateliers WHERE id = :id', ['id' => $id])->fetch();
    if (!$atelier) {
        rediriger('ateliers.php', "Cet atelier n’existe pas.", 'erreur');
    }
    $sql = 'SELECT COUNT(*) FROM inscriptions_ateliers WHERE atelier_id = :id';
    $nbInscrits = (int) requete($pdo, $sql, ['id' => $id])->fetchColumn();
}

// Les valeurs du formulaire : celles envoyées, sinon celles de la base (ou par défaut)
$titreAtelier = trim($_POST['titre'] ?? $atelier['titre']);
$description = trim($_POST['description'] ?? $atelier['description']);
$date = $_POST['date'] ?? ($modification ? date('Y-m-d', strtotime($atelier['date_atelier'])) : '');
$heure = $_POST['heure'] ?? ($modification ? date('H:i', strtotime($atelier['date_atelier'])) : '10:00');
$duree = (int) ($_POST['duree'] ?? $atelier['duree']);
$places = trim($_POST['places'] ?? (string) $atelier['nb_places']);
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($titreAtelier === '' || mb_strlen($titreAtelier) > 100) {
        $erreurs['titre'] = "Le titre est obligatoire (100 caractères au plus).";
    }
    if ($description === '') {
        $erreurs['description'] = "La description est obligatoire.";
    }
    // Une nouvelle date ne peut pas être dans le passé
    // (un atelier déjà passé peut quand même être corrigé s'il garde sa date)
    $dateActuelle = $modification ? date('Y-m-d', strtotime($atelier['date_atelier'])) : '';
    if (!dateValide($date)) {
        $erreurs['date'] = "Choisissez une date valide.";
    } elseif ($date < $aujourdhui && $date !== $dateActuelle) {
        $erreurs['date'] = "La date ne peut pas être dans le passé.";
    }
    // L'heure au format HH:MM, par exemple 10:00
    if (strlen($heure) !== 5 || date('H:i', strtotime('2000-01-01 ' . $heure)) !== $heure) {
        $erreurs['heure'] = "Choisissez une heure valide (ex. : 10:00).";
    }
    if (!in_array($duree, DUREES_ATELIER)) {
        $erreurs['duree'] = "Choisissez une durée de la liste.";
    }
    // Le nombre de places : un nombre entier, et pas moins que les inscrits déjà là
    if (!ctype_digit($places) || (int) $places < 1 || (int) $places > PLACES_MAX_ATELIER) {
        $erreurs['places'] = "Le nombre de places doit être compris entre 1 et " . PLACES_MAX_ATELIER . ".";
    } elseif ((int) $places < $nbInscrits) {
        $erreurs['places'] = "Il y a déjà $nbInscrits inscrit(s) : le nombre de places ne peut pas être plus petit.";
    }

    if (empty($erreurs)) {
        $valeurs = [
            'titre' => $titreAtelier,
            'description' => $description,
            'date' => $date . ' ' . $heure . ':00',
            'duree' => $duree,
            'places' => (int) $places,
        ];
        if ($modification) {
            $valeurs['id'] = $id;
            requete($pdo, 'UPDATE ateliers SET titre = :titre, description = :description, date_atelier = :date,
                           duree = :duree, nb_places = :places WHERE id = :id', $valeurs);
            rediriger('ateliers.php', "L’atelier « $titreAtelier » est modifié.");
        }
        requete($pdo, 'INSERT INTO ateliers (titre, description, date_atelier, duree, nb_places)
                       VALUES (:titre, :description, :date, :duree, :places)', $valeurs);
        rediriger('ateliers.php', "Atelier « $titreAtelier » créé : les membres peuvent s’y inscrire.");
    }
}

// En modification : la liste des inscrits
$inscrits = [];
if ($modification) {
    $inscrits = requete($pdo,
        'SELECT membres.pseudo, membres.email, inscriptions_ateliers.date_inscription
         FROM inscriptions_ateliers JOIN membres ON inscriptions_ateliers.membre_id = membres.id
         WHERE inscriptions_ateliers.atelier_id = :id
         ORDER BY inscriptions_ateliers.date_inscription',
        ['id' => $id]
    )->fetchAll();
}

$titre = $modification ? 'Modifier un atelier' : 'Créer un atelier';
$menuActif = 'ateliers.php';
require __DIR__ . '/../inc/header.php';
?>

<p class="petit"><a href="ateliers.php">Ateliers</a> / <?= $titre ?></p>
<h1><?= $titre ?></h1>

<?php if (!empty($erreurs)): ?>
    <p class="message message-erreur">L’atelier n’a pas été enregistré : corrigez les champs en rouge.</p>
<?php endif; ?>

<form class="formulaire" method="post" style="margin-bottom: 32px">
    <div class="<?= classeChamp($erreurs, 'titre') ?>">
        <label for="titre">Titre</label>
        <input type="text" id="titre" name="titre" value="<?= e($titreAtelier) ?>" maxlength="100" placeholder="ex. : Réparer son vélo" required>
        <?= messageErreur($erreurs, 'titre') ?>
    </div>

    <div class="<?= classeChamp($erreurs, 'description') ?>">
        <label for="description">Description</label>
        <textarea id="description" name="description"><?= e($description) ?></textarea>
        <?= messageErreur($erreurs, 'description') ?>
    </div>

    <div class="deux-colonnes">
        <div class="<?= classeChamp($erreurs, 'date') ?>">
            <label for="date">Date <span class="gris">· en principe un samedi</span></label>
            <input type="date" id="date" name="date" value="<?= e($date) ?>" required>
            <?= messageErreur($erreurs, 'date') ?>
        </div>
        <div class="<?= classeChamp($erreurs, 'heure') ?>">
            <label for="heure">Heure de début</label>
            <input type="time" id="heure" name="heure" value="<?= e($heure) ?>" required>
            <?= messageErreur($erreurs, 'heure') ?>
        </div>
        <div class="<?= classeChamp($erreurs, 'duree') ?>">
            <label for="duree">Durée</label>
            <select id="duree" name="duree">
                <?php foreach (DUREES_ATELIER as $d): ?>
                    <option value="<?= $d ?>" <?= $d === $duree ? 'selected' : '' ?>><?= formaterDuree($d) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($erreurs, 'duree') ?>
        </div>
        <div class="<?= classeChamp($erreurs, 'places') ?>">
            <label for="places">Nombre de places</label>
            <input type="text" id="places" name="places" value="<?= e($places) ?>" maxlength="2" required>
            <?= messageErreur($erreurs, 'places') ?>
        </div>
    </div>

    <div class="actions">
        <button class="bouton bouton-orange"><?= $modification ? 'Enregistrer' : 'Créer l’atelier' ?></button>
        <a href="ateliers.php">Annuler</a>
    </div>
</form>

<?php if ($modification): ?>
    <h2>Inscrits <span class="gris petit">(<?= count($inscrits) ?> / <?= $atelier['nb_places'] ?>)</span></h2>
    <?php if (count($inscrits) === 0): ?>
        <p class="gris">Personne n’est encore inscrit.</p>
    <?php else: ?>
        <div class="tableau-boite">
            <table>
                <tr><th>Membre</th><th>E-mail</th><th>Inscrit le</th></tr>
                <?php foreach ($inscrits as $i): ?>
                    <tr>
                        <td><strong><?= e($i['pseudo']) ?></strong></td>
                        <td><?= e($i['email']) ?></td>
                        <td><?= date('d/m/Y', strtotime($i['date_inscription'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../inc/footer.php'; ?>
