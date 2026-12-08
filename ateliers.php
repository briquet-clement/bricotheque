<?php
// Lot 2 (L4) : les ateliers du samedi.
// Tout le monde voit les prochains ateliers ; un membre connecté s'inscrit ou se désinscrit.
require __DIR__ . '/inc/init.php';

$maintenant = date('Y-m-d H:i:s');
$membreId = isset($_SESSION['membre']) ? (int) $_SESSION['membre']['id'] : 0;

// L'inscription et la désinscription, toujours en POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($membreId === 0) {
        rediriger('connexion.php', "Connectez-vous pour vous inscrire à un atelier.", 'erreur');
    }
    $action = $_POST['action'] ?? '';

    // L'atelier doit exister et ne pas être déjà passé
    $atelier = requete($pdo,
        'SELECT ateliers.*, COUNT(inscriptions_ateliers.id) AS nb_inscrits
         FROM ateliers LEFT JOIN inscriptions_ateliers ON inscriptions_ateliers.atelier_id = ateliers.id
         WHERE ateliers.id = :id AND ateliers.date_atelier > :maintenant
         GROUP BY ateliers.id',
        ['id' => (int) ($_POST['atelier'] ?? 0), 'maintenant' => $maintenant]
    )->fetch();
    if (!$atelier) {
        rediriger('ateliers.php', "Cet atelier n’existe pas ou il est déjà passé.", 'erreur');
    }
    $valeurs = ['atelier' => $atelier['id'], 'membre' => $membreId];

    if ($action === 'inscrire') {
        $sql = 'SELECT COUNT(*) FROM inscriptions_ateliers WHERE atelier_id = :atelier AND membre_id = :membre';
        if (requete($pdo, $sql, $valeurs)->fetchColumn() > 0) {
            rediriger('ateliers.php', "Vous êtes déjà inscrit à « " . $atelier['titre'] . " ».", 'erreur');
        }
        // Dans la limite des places
        if ($atelier['nb_inscrits'] >= $atelier['nb_places']) {
            rediriger('ateliers.php', "Désolé, l’atelier « " . $atelier['titre'] . " » est complet.", 'erreur');
        }
        requete($pdo, 'INSERT INTO inscriptions_ateliers (atelier_id, membre_id) VALUES (:atelier, :membre)', $valeurs);
        rediriger('ateliers.php', "Vous êtes inscrit à « " . $atelier['titre'] . " », "
            . formaterDateHeure($atelier['date_atelier']) . ".");
    }

    if ($action === 'desinscrire') {
        $desinscription = requete($pdo,
            'DELETE FROM inscriptions_ateliers WHERE atelier_id = :atelier AND membre_id = :membre', $valeurs);
        if ($desinscription->rowCount() === 1) {
            rediriger('ateliers.php', "Votre inscription à « " . $atelier['titre'] . " » est annulée.");
        }
        rediriger('ateliers.php', "Vous n’étiez pas inscrit à cet atelier.", 'erreur');
    }
}

// Les prochains ateliers, le plus proche en premier, avec leur nombre d'inscrits
$ateliers = requete($pdo,
    'SELECT ateliers.*, COUNT(inscriptions_ateliers.id) AS nb_inscrits
     FROM ateliers LEFT JOIN inscriptions_ateliers ON inscriptions_ateliers.atelier_id = ateliers.id
     WHERE ateliers.date_atelier > :maintenant
     GROUP BY ateliers.id
     ORDER BY ateliers.date_atelier',
    ['maintenant' => $maintenant]
)->fetchAll();

// Les ateliers auxquels le membre connecté est inscrit
$mesInscriptions = [];
if ($membreId > 0) {
    $mesInscriptions = requete($pdo,
        'SELECT atelier_id FROM inscriptions_ateliers WHERE membre_id = :membre',
        ['membre' => $membreId]
    )->fetchAll(PDO::FETCH_COLUMN);
}

$titre = 'Ateliers';
require __DIR__ . '/inc/header.php';
?>

<div class="barre-catalogue">
    <div>
        <h1>Les ateliers du samedi</h1>
        <p class="gris">Apprendre à réparer, bricoler et entretenir ses outils, entre voisins, au local.</p>
    </div>
</div>

<?php if (count($ateliers) === 0): ?>
    <p class="message message-info">Aucun atelier n’est prévu pour l’instant. Revenez bientôt !</p>
<?php endif; ?>

<div class="cartes-3">
    <?php foreach ($ateliers as $a): ?>
        <?php
        $placesRestantes = $a['nb_places'] - $a['nb_inscrits'];
        $inscrit = in_array($a['id'], $mesInscriptions);
        ?>
        <div class="encadre">
            <p class="actions">
                <?php if ($inscrit): ?>
                    <span class="badge badge-en_cours">Inscrit</span>
                <?php elseif ($placesRestantes <= 0): ?>
                    <span class="badge badge-retard">Complet</span>
                <?php else: ?>
                    <span class="badge badge-dispo"><?= $placesRestantes ?> place(s) restante(s)</span>
                <?php endif; ?>
                <span class="badge badge-categorie"><?= formaterDuree((int) $a['duree']) ?></span>
            </p>
            <h2><?= e($a['titre']) ?></h2>
            <p><strong><?= ucfirst(formaterDateHeure($a['date_atelier'])) ?></strong></p>
            <p class="gris"><?= nl2br(e($a['description'])) ?></p>
            <p class="gris petit"><?= $a['nb_inscrits'] ?> / <?= $a['nb_places'] ?> inscrits</p>

            <?php if ($membreId === 0): ?>
                <a class="bouton" href="connexion.php">Se connecter pour s’inscrire</a>
            <?php elseif ($inscrit): ?>
                <form method="post">
                    <input type="hidden" name="atelier" value="<?= $a['id'] ?>">
                    <button class="bouton bouton-danger" name="action" value="desinscrire">Me désinscrire</button>
                </form>
            <?php elseif ($placesRestantes > 0): ?>
                <form method="post">
                    <input type="hidden" name="atelier" value="<?= $a['id'] ?>">
                    <button class="bouton bouton-orange" name="action" value="inscrire">M’inscrire</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<p class="gris petit" style="margin-top: 24px">Les ateliers ont lieu au local, 12 rue Saint-Romain. Inscription gratuite pour les membres.</p>

<?php require __DIR__ . '/inc/footer.php'; ?>
