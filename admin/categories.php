<?php
// l'association peut ajouter des catégories
// Lot 2 (L5) : les bénévoles peuvent aussi les renommer et les supprimer
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$erreurs = [];
$nom = trim($_POST['nom'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'ajouter';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'ajouter') {
        if ($nom === '' || mb_strlen($nom) > 50) {
            $erreurs['nom'] = "Le nom est obligatoire (50 caractères au plus).";
        } elseif (requete($pdo, 'SELECT COUNT(*) FROM categories WHERE nom = :nom', ['nom' => $nom])->fetchColumn() > 0) {
            $erreurs['nom'] = "Cette catégorie existe déjà.";
        } else {
            requete($pdo, 'INSERT INTO categories (nom) VALUES (:nom)', ['nom' => $nom]);
            rediriger('categories.php', "Catégorie « $nom » ajoutée.");
        }
    } else {
        // Renommer ou supprimer : la catégorie doit exister
        $categorie = requete($pdo, 'SELECT id, nom FROM categories WHERE id = :id', ['id' => $id])->fetch();
        if (!$categorie) {
            rediriger('categories.php', "Cette catégorie n’existe pas.", 'erreur');
        }

        if ($action === 'renommer') {
            // Même règle qu'à l'ajout, sans comparer la catégorie à elle-même
            $sql = 'SELECT COUNT(*) FROM categories WHERE nom = :nom AND id != :id';
            if ($nom === '' || mb_strlen($nom) > 50) {
                rediriger('categories.php', "Le nom est obligatoire (50 caractères au plus).", 'erreur');
            } elseif (requete($pdo, $sql, ['nom' => $nom, 'id' => $id])->fetchColumn() > 0) {
                rediriger('categories.php', "Une catégorie « $nom » existe déjà.", 'erreur');
            }
            requete($pdo, 'UPDATE categories SET nom = :nom WHERE id = :id', ['nom' => $nom, 'id' => $id]);
            rediriger('categories.php', "« " . $categorie['nom'] . " » est renommée « $nom ».");
        }

        if ($action === 'supprimer') {
            // Une catégorie qui contient encore des outils ne peut pas être supprimée
            // (les outils retirés comptent aussi : leur historique est conservé)
            $sql = 'SELECT COUNT(*) FROM outils WHERE categorie_id = :id';
            $nbOutils = requete($pdo, $sql, ['id' => $id])->fetchColumn();
            if ($nbOutils > 0) {
                rediriger('categories.php', "Impossible : « " . $categorie['nom'] . " » contient encore $nbOutils outil(s).", 'erreur');
            }
            requete($pdo, 'DELETE FROM categories WHERE id = :id', ['id' => $id]);
            rediriger('categories.php', "Catégorie « " . $categorie['nom'] . " » supprimée.");
        }
    }
}

$categories = requete($pdo,
    'SELECT categories.id, categories.nom, COUNT(outils.id) AS nb_outils
     FROM categories LEFT JOIN outils ON outils.categorie_id = categories.id
     GROUP BY categories.id, categories.nom
     ORDER BY categories.nom'
)->fetchAll();

$titre = 'Catégories';
require __DIR__ . '/../inc/header.php';
?>

<h1>Catégories</h1>

<form class="formulaire formulaire-etroit" method="post" style="margin-bottom: 24px">
    <input type="hidden" name="action" value="ajouter">
    <div class="<?= classeChamp($erreurs, 'nom') ?>">
        <label for="nom">Nouvelle catégorie</label>
        <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" maxlength="50" required>
        <?= messageErreur($erreurs, 'nom') ?>
    </div>
    <button class="bouton bouton-orange">Ajouter</button>
</form>

<div class="tableau-boite">
    <table>
        <tr><th>Catégorie (renommer)</th><th>Nombre d’outils</th><th>Supprimer</th></tr>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td>
                    <form method="post" class="actions">
                        <input type="hidden" name="action" value="renommer">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <div class="champ champ-ligne">
                            <label for="nom-<?= $c['id'] ?>" class="invisible">Nouveau nom de <?= e($c['nom']) ?></label>
                            <input type="text" id="nom-<?= $c['id'] ?>" name="nom" value="<?= e($c['nom']) ?>" maxlength="50" required>
                        </div>
                        <button class="bouton bouton-retour">Renommer</button>
                    </form>
                </td>
                <td><?= $c['nb_outils'] ?></td>
                <td>
                    <?php if ($c['nb_outils'] == 0): ?>
                        <form method="post">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button class="bouton bouton-danger">Supprimer</button>
                        </form>
                    <?php else: ?>
                        <span class="gris petit">Contient encore des outils</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require __DIR__ . '/../inc/footer.php'; ?>
