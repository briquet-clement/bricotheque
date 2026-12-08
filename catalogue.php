<?php
require __DIR__ . '/inc/init.php';

$q = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

// Les catégories pour les filtres, avec leur nombre d'exemplaires
$categories = requete($pdo,
    'SELECT categories.id, categories.nom, COUNT(exemplaires.id) AS nb
     FROM categories
     LEFT JOIN outils ON outils.categorie_id = categories.id
     LEFT JOIN exemplaires ON exemplaires.outil_id = outils.id AND exemplaires.retire = 0
     GROUP BY categories.id, categories.nom
     ORDER BY categories.nom'
)->fetchAll();

// Les catégories cochées. Avec name="categorie[]", PHP reçoit un tableau.
// On ne garde que des numéros de catégories qui existent vraiment.
$choix = $_GET['categorie'] ?? [];
if (!is_array($choix)) {
    $choix = [$choix];
}
$cochees = [];
foreach ($choix as $valeur) {
    if (in_array((int) $valeur, array_column($categories, 'id')) && !in_array((int) $valeur, $cochees)) {
        $cochees[] = (int) $valeur;
    }
}
// Les filtres : catégories cochées et recherche par le nom
$where = 'WHERE exemplaires.retire = 0';
$valeurs = [];
if (count($cochees) > 0) {
    // Une étiquette par catégorie cochée : IN (:cat0, :cat1, ...)
    $etiquettes = [];
    foreach ($cochees as $i => $id) {
        $etiquettes[] = ':cat' . $i;
        $valeurs['cat' . $i] = $id;
    }
    $where .= ' AND outils.categorie_id IN (' . implode(', ', $etiquettes) . ')';
}
if ($q !== '') {
    $where .= ' AND outils.nom LIKE :q';
    $valeurs['q'] = '%' . $q . '%';
}

// Le nombre de résultats, pour la pagination
$sql = 'SELECT COUNT(DISTINCT outils.id) FROM outils
        JOIN exemplaires ON exemplaires.outil_id = outils.id ' . $where;
$nbResultats = (int) requete($pdo, $sql, $valeurs)->fetchColumn();
$nbPages = max(1, (int) ceil($nbResultats / OUTILS_PAR_PAGE));
$page = min($page, $nbPages);
$offset = ($page - 1) * OUTILS_PAR_PAGE;

// Les outils de la page, avec leur nombre d'exemplaires
// et combien sont sortis en ce moment (emprunts en cours).
// LIMIT et OFFSET sont des nombres calculés ici (pas tapés par le visiteur) :
// on peut les écrire directement dans la requête.
$sql = 'SELECT outils.id, outils.nom, outils.photo, categories.nom AS categorie,
               COUNT(DISTINCT exemplaires.id) AS nb_exemplaires,
               COUNT(DISTINCT emprunts.id) AS nb_sortis
        FROM outils
        JOIN categories ON outils.categorie_id = categories.id
        JOIN exemplaires ON exemplaires.outil_id = outils.id
        LEFT JOIN emprunts ON emprunts.exemplaire_id = exemplaires.id AND emprunts.statut = \'en_cours\'
        ' . $where . '
        GROUP BY outils.id, outils.nom, outils.photo, categories.nom
        ORDER BY outils.nom
        LIMIT ' . OUTILS_PAR_PAGE . ' OFFSET ' . $offset;
$outils = requete($pdo, $sql, $valeurs)->fetchAll();

// Un lien vers le catalogue qui garde la recherche et les catégories cochées
function lienCatalogue(array $categories, string $q, int $page = 1): string
{
    $lien = 'catalogue.php?q=' . urlencode($q);
    foreach ($categories as $id) {
        $lien .= '&categorie[]=' . $id;
    }
    return $page > 1 ? $lien . '&page=' . $page : $lien;
}

$titre = 'Catalogue';
require __DIR__ . '/inc/header.php';
?>

<h1>Le catalogue</h1>
<p class="gris"><?= array_sum(array_column($categories, 'nb')) ?> outils · un même outil peut exister en plusieurs exemplaires</p>

<!-- Un seul formulaire (GET) pour la recherche ET les catégories :
     chercher garde les cases cochées, filtrer garde la recherche. -->
<form method="get" action="catalogue.php">
    <input type="checkbox" id="filtres-ouverts" class="case-cachee">

    <div class="barre-recherche">
        <label for="filtres-ouverts" class="bouton-categories">
            Catégories<?= count($cochees) > 0 ? ' (' . count($cochees) . ')' : '' ?> <span class="fleche">▾</span>
        </label>
        <label for="q" class="invisible">Rechercher un outil</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Ex. : perceuse, échelle…">
        <button class="bouton bouton-recherche">
            <svg class="loupe" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.5"/>
                <line x1="15.5" y1="15.5" x2="21" y2="21" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            <span class="texte-recherche">Rechercher</span>
        </button>
    </div>

    <div class="catalogue-corps">
        <aside class="filtres-cote">
            <fieldset>
                <legend class="filtres-titre">Catégories</legend>
                <?php foreach ($categories as $c): ?>
                    <label class="case">
                        <input type="checkbox" name="categorie[]" value="<?= $c['id'] ?>" <?= in_array((int) $c['id'], $cochees) ? 'checked' : '' ?>>
                        <span><?= e($c['nom']) ?></span>
                        <span class="gris petit"><?= $c['nb'] ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <div class="actions">
                <button class="bouton bouton-petit">Appliquer</button>
                <?php if (count($cochees) > 0): ?>
                    <a href="<?= e(lienCatalogue([], $q)) ?>">Tout décocher</a>
                <?php endif; ?>
            </div>
        </aside>

        <div class="catalogue-resultats">
            <?php if ($q !== ''): ?>
                <p><?= $nbResultats ?> résultat(s) pour « <?= e($q) ?> » · <a href="<?= e(lienCatalogue($cochees, '')) ?>">effacer la recherche</a></p>
            <?php endif; ?>

            <?php if (count($outils) === 0): ?>
                <p class="message message-info">Aucun outil ne correspond pour l’instant.</p>
            <?php endif; ?>

            <div class="grille">
                <?php foreach ($outils as $outil): ?>
                    <?php $libres = $outil['nb_exemplaires'] - $outil['nb_sortis']; ?>
                    <a class="carte" href="outil.php?id=<?= $outil['id'] ?>">
                        <?= photoOutil($outil['photo'], $outil['nom']) ?>
                        <div class="carte-texte">
                            <span class="gris petit"><?= e($outil['categorie']) ?></span>
                            <strong><?= e($outil['nom']) ?></strong>
                            <span class="gris petit"><?= $outil['nb_exemplaires'] ?> exemplaire(s)</span>
                            <?php if ($libres > 0): ?>
                                <span class="badge badge-dispo"><?= $outil['nb_exemplaires'] > 1 ? $libres . ' disponible(s) sur ' . $outil['nb_exemplaires'] : 'Disponible' ?></span>
                            <?php else: ?>
                                <span class="badge badge-pris">Emprunté</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($nbPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php for ($i = 1; $i <= $nbPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="actif"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= e(lienCatalogue($cochees, $q, $i)) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php require __DIR__ . '/inc/footer.php'; ?>
