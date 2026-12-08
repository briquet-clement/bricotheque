<?php
require __DIR__ . '/inc/init.php';
// Les 4 derniers outils ajoutés au catalogue
// (seulement ceux qui ont encore au moins un exemplaire au catalogue)
$sql = 'SELECT outils.id, outils.nom, outils.photo, categories.nom AS categorie
        FROM outils
        JOIN categories ON outils.categorie_id = categories.id
        JOIN exemplaires ON exemplaires.outil_id = outils.id
        WHERE exemplaires.retire = 0
        GROUP BY outils.id, outils.nom, outils.photo, categories.nom, outils.date_ajout
        ORDER BY outils.date_ajout DESC
        LIMIT 4';
$nouveautes = $pdo->query($sql)->fetchAll();
// Pour un membre connecté, l'étape 1 de « Comment ça marche » change :
// on affiche ses réservations en cours à la place de « Créez votre compte »
$nbEnCours = 0;
if (isset($_SESSION['membre'])) {
    $sql = "SELECT COUNT(*) FROM emprunts WHERE membre_id = :id AND statut IN ('en_attente', 'en_cours')";
    $nbEnCours = requete($pdo, $sql, ['id' => $_SESSION['membre']['id']])->fetchColumn();
}
$titre = 'Accueil';
// La bande verte du haut prend toute la largeur de l'écran :
// le reste de la page est rangé dans un .conteneur
$pleineLargeur = true;
require __DIR__ . '/inc/header.php';
?>

<section class="hero">
    <div class="conteneur">
        <p class="sur-titre">Prêt d’outils entre voisins · Rouen</p>
        <h1>Une perceuse, ça se partage.</h1>
        <p>Perceuses, scies, échelles, matériel de jardin… Créez votre compte, réservez en ligne et récupérez l’outil au local, quartier Saint-Romain.</p>
        <div class="actions">
            <a class="bouton bouton-orange" href="catalogue.php">Voir le catalogue</a>
            <?php if (!isset($_SESSION['membre'])): ?>
                <a class="bouton bouton-contour" href="inscription.php">Créer mon compte</a>
            <?php endif; ?>
        </div>
        <div class="chiffres">
            <div class="chiffre"><strong>80</strong>outils en 8 catégories</div>
            <div class="chiffre"><strong>2019</strong>créée par des voisins</div>
            <div class="chiffre"><strong>15 €</strong>l’adhésion, pour un an</div>
            <div class="chiffre"><strong><?= DUREE_MAX_JOURS ?> j</strong>de prêt au maximum</div>
        </div>
    </div>
</section>

<div class="conteneur">
    <section class="section">
        <h2>Qui sommes-nous ?</h2>
        <p class="citation">Une perceuse ne sert que quelques minutes dans toute sa vie.</p>
        <p class="intro">La Bricothèque a été créée en 2019 par des voisins du quartier Saint-Romain. Alors autant la partager, plutôt que d’en acheter une chacun.</p>
        <div class="valeurs">
            <div>
            <span class="pastille">
                <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
                <h3>Le partage</h3>
                <p class="gris">Un outil sert à tout le quartier, pas à un seul placard.</p>
            </div>
            <div>
            <span class="pastille">
                <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
                <h3>L’entraide</h3>
                <p class="gris">Des conseils entre voisins à chaque permanence.</p>
            </div>
            <div>
            <span class="pastille">
                <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
            </span>
                <h3>Moins de gaspillage</h3>
                <p class="gris">Moins d’achats, moins d’outils qui dorment.</p>
            </div>
        </div>
    </section>
</div>
<!-- Comment ça marche : une bande vert clair, les étapes 1 → 2 → 3 -->
<section class="bande-etapes">
    <div class="conteneur">
        <h2>Comment ça marche</h2>
        <ol class="etapes">
            <li>
                <?php if (isset($_SESSION['membre'])): ?>
                    <span class="numero numero-fait">✓</span>
                    <h3>Votre compte est prêt</h3>
                    <p>Vous avez <strong><?= $nbEnCours ?> réservation(s) en cours sur <?= MAX_EMPRUNTS_EN_COURS ?></strong>.</p>
                <?php else: ?>
                    <span class="numero">1</span>
                    <h3>Créez votre compte</h3>
                    <p>L’inscription est gratuite et vous permet de réserver tout de suite.</p>
                <?php endif; ?>
            </li>
            <li>
                <span class="numero">2</span>
                <h3>Réservez un outil</h3>
                <p>Choisissez un retrait et un retour un mercredi ou un samedi, <?= DUREE_MAX_JOURS ?> jours maximum.</p>
            </li>
            <li>
                <span class="numero">3</span>
                <h3>Passez au local</h3>
                <p><strong><?= ucfirst(HORAIRES) ?>.</strong> Un bénévole vous remet l’outil. L’adhésion de 15 € se règle au premier retrait.</p>
            </li>
        </ol>
        <div class="actions">
            <?php if (isset($_SESSION['membre'])): ?>
                <a class="bouton bouton-orange" href="catalogue.php">Réserver un outil</a>
                <a href="mes-emprunts.php">Voir mes emprunts</a>
            <?php else: ?>
                <a class="bouton bouton-orange" href="inscription.php">Créer mon compte</a>
                <a href="catalogue.php">Voir le catalogue</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="conteneur">
<section class="section">
    <h2>Nouveautés au catalogue</h2>
    <div class="grille">
        <?php foreach ($nouveautes as $outil): ?>
            <a class="carte" href="outil.php?id=<?= $outil['id'] ?>">
                <?= photoOutil($outil['photo'], $outil['nom']) ?>
                <div class="carte-texte">
                    <span class="badge badge-nouveau">Nouveau</span>
                    <span class="gris petit"><?= e($outil['categorie']) ?></span>
                    <strong><?= e($outil['nom']) ?></strong>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <p><a href="catalogue.php">Tout le catalogue →</a></p>
</section>

<section class="infos">
    <div>
        <p class="sur-titre">Le local</p>
        <strong>12 rue Saint-Romain</strong>
        <p>76000 Rouen</p>
    </div>
    <div>
        <p class="sur-titre">Permanences</p>
        <strong>Mercredi 17 h – 19 h<br>Samedi 10 h – 12 h</strong>
        <p>Les outils sortent et rentrent uniquement pendant les permanences.</p>
    </div>
    <div>
        <p class="sur-titre">Adhésion</p>
        <strong>15 € par an</strong>
        <p>À régler au local lors de votre premier retrait, en espèces ou par chèque. Pas de paiement en ligne.</p>
    </div>
</section>
</div>
<?php require __DIR__ . '/inc/footer.php'; ?>
