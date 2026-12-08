<?php
// Dans le dossier admin/, les liens doivent remonter d'un dossier
$estAdmin = basename(dirname($_SERVER['PHP_SELF'])) === 'admin';
$racine = $estAdmin ? '../' : '';
$pageEnCours = basename($_SERVER['PHP_SELF']);
$pleineLargeur = $pleineLargeur ?? false;

// Le message de la page précédente : affiché une seule fois, puis effacé
$flash = $_SESSION['flash'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'ok';
unset($_SESSION['flash'], $_SESSION['flash_type']);

// Le menu dépend du profil : visiteur, membre ou bénévole
$menu = ['index.php' => 'Accueil', 'catalogue.php' => 'Catalogue', 'ateliers.php' => 'Ateliers'];
if (isset($_SESSION['membre'])) {
    $menu['mes-emprunts.php'] = 'Mes emprunts';
    $menu['profil.php'] = 'Mon profil';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> · La Bricothèque</title>
    <link rel="stylesheet" href="<?= $racine ?>css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
<header class="entete" id="haut">
    <div class="conteneur entete-ligne">
        <a class="logo" href="<?= $racine ?>index.php">
            <img src="<?= $racine ?>img/logo.svg" alt="" width="42" height="42">
            <span>La Bricothèque</span>
        </a>

        <!-- Hamburgerrrr -->
        <input type="checkbox" id="menu-ouvert" class="case-cachee">
        <label for="menu-ouvert" class="menu-bouton">
            <span class="invisible">Ouvrir le menu</span>
            <span class="trait"></span><span class="trait"></span><span class="trait"></span>
        </label>

        <nav class="menu">
            <?php foreach ($menu as $fichier => $libelle): ?>
                <a href="<?= $racine . $fichier ?>"
                   class="<?= !$estAdmin && $pageEnCours === $fichier ? 'actif' : '' ?>"><?= $libelle ?></a>
            <?php endforeach; ?>

            <?php if (estBenevole()): ?>
                <a href="<?= $racine ?>admin/emprunts.php" class="<?= $estAdmin ? 'actif' : '' ?>">Administration</a>
            <?php endif; ?>

            <?php if (isset($_SESSION['membre'])): ?>
                <span class="bonjour">Bonjour <strong><?= e($_SESSION['membre']['pseudo']) ?></strong></span>
                <form method="post" action="<?= $racine ?>deconnexion.php">
                    <button class="bouton bouton-contour">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="connexion.php" class="<?= $pageEnCours === 'connexion.php' ? 'actif' : '' ?>">Connexion</a>
                <a href="inscription.php" class="bouton bouton-orange">Devenir membre</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="<?= $pleineLargeur ? '' : 'conteneur' ?> contenu">
    <?php if ($flash !== ''): ?>
        <div class="<?= $pleineLargeur ? 'conteneur' : '' ?>">
            <p class="message message-<?= $flashType ?>"><?= e($flash) ?></p>
        </div>
    <?php endif; ?>

<?php if ($estAdmin): ?>
    <!-- Les pages admin/ : le menu de l'administration à gauche -->
    <div class="admin">
        <nav class="admin-menu">
            <span class="sur-titre gris">Administration</span>
            <?php
            $pagesAdmin = [
                'emprunts.php' => 'Emprunts et retards',
                'outils.php' => 'Outils et exemplaires',
                'categories.php' => 'Catégories',
                'cotisations.php' => 'Cotisations',
                'ateliers.php' => 'Ateliers',
                'membres.php' => 'Membres',
            ];
            ?>
            <?php foreach ($pagesAdmin as $fichier => $libelle): ?>
                <a href="<?= $fichier ?>" class="<?= ($menuActif ?? $pageEnCours) === $fichier ? 'actif' : '' ?>"><?= $libelle ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-contenu">
<?php endif; ?>
