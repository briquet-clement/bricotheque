<?php
require __DIR__ . '/inc/init.php';

$id = (int) ($_GET['id'] ?? 0);
$aujourdhui = date('Y-m-d');

$outil = requete($pdo,
    'SELECT outils.*, categories.nom AS categorie
     FROM outils JOIN categories ON outils.categorie_id = categories.id
     WHERE outils.id = :id',
    ['id' => $id]
)->fetch();

// Ses exemplaires encore au catalogue
$exemplaires = requete($pdo,
    'SELECT id, numero_inventaire, etat FROM exemplaires
     WHERE outil_id = :id AND retire = 0 ORDER BY numero_inventaire',
    ['id' => $id]
)->fetchAll();

// L'outil n'existe pas, ou tous ses exemplaires ont été retirés
if (!$outil || count($exemplaires) === 0) {
    http_response_code(404);
    $titre = 'Outil introuvable';
    require __DIR__ . '/inc/header.php';
    echo '<h1>Cet outil n’existe pas</h1><p class="gris">Il a peut-être été retiré du catalogue.</p>';
    echo '<p><a class="bouton" href="catalogue.php">Retour au catalogue</a></p>';
    require __DIR__ . '/inc/footer.php';
    exit;
}

// Les permanences proposées : le retrait dans les 8 prochaines semaines,
// le retour jusqu'à 14 jours plus tard
$permanencesRetrait = prochainesPermanences(56);
$permanencesRetour = prochainesPermanences(56 + DUREE_MAX_JOURS);

// Par défaut : retrait à la prochaine permanence, retour une semaine plus tard
$dates = array_keys($permanencesRetrait);
$choixExemplaire = (int) ($_POST['exemplaire'] ?? 0);
$debut = $_POST['debut'] ?? $dates[0];
$fin = $_POST['fin'] ?? $dates[2];
$erreurs = [];

// La réservation, envoyée en POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // RG2 : seul un membre connecté peut réserver
    if (!isset($_SESSION['membre'])) {
        rediriger('connexion.php', "Connectez-vous pour réserver un outil.", 'erreur');
    }
    $membreId = $_SESSION['membre']['id'];

    // L'exemplaire doit appartenir à cet outil
    if (!in_array($choixExemplaire, array_column($exemplaires, 'id'))) {
        $erreurs['exemplaire'] = "Choisissez un exemplaire.";
    }

    // Dates : un mercredi ou un samedi de la liste proposee
    if (!isset($permanencesRetrait[$debut])) {
        $erreurs['debut'] = "Choisissez un jour de retrait parmi les permanences proposées.";
    }
    if (!isset($permanencesRetour[$fin])) {
        $erreurs['fin'] = "Choisissez un jour de retour parmi les permanences proposées.";
    } elseif (!isset($erreurs['debut']) && $fin <= $debut) {
        $erreurs['fin'] = "Le retour doit être après le retrait.";
    } elseif (!isset($erreurs['debut']) && nbJoursEntre($debut, $fin) > DUREE_MAX_JOURS) {
        $erreurs['fin'] = "Un emprunt dure " . DUREE_MAX_JOURS . " jours au maximum.";
    }

    // pas de nouvelle réservation avec un emprunt en retard
    $sql = "SELECT COUNT(*) FROM emprunts
            WHERE membre_id = :membre AND statut = 'en_cours' AND date_retour_prevue < :aujourdhui";
    $nbRetards = requete($pdo, $sql, ['membre' => $membreId, 'aujourdhui' => $aujourdhui])->fetchColumn();

    // 3 réservations ou emprunts en cours au maximum
    $sql = "SELECT COUNT(*) FROM emprunts WHERE membre_id = :membre AND statut IN ('en_attente', 'en_cours')";
    $nbEnCours = requete($pdo, $sql, ['membre' => $membreId])->fetchColumn();

    if ($nbRetards > 0) {
        $erreurs['general'] = "Vous avez un outil en retard : rapportez-le au local avant de réserver à nouveau.";
    } elseif (!cotisationDeLAnnee($pdo, $membreId)) {
        // Lot 2 (L1) : sans cotisation payée pour l'année en cours, pas de réservation
        $erreurs['general'] = "Votre cotisation " . date('Y') . " n’est pas réglée : payez-la au local ("
            . MONTANT_COTISATION . " €, espèces ou chèque) pour pouvoir réserver.";
    } elseif ($nbEnCours >= MAX_EMPRUNTS_EN_COURS) {
        $erreurs['general'] = "Vous avez déjà " . MAX_EMPRUNTS_EN_COURS . " réservations ou emprunts en cours.";
    }

    // l'exemplaire ne doit pas être pris sur cette période.
    // Le >= interdit aussi de commencer le jour même d'un retour :
    // l'association veut le temps de vérifier l'outil.
    // Un exemplaire en retard n'est pas revenu : il reste bloqué jusqu'à son retour.
    if (empty($erreurs)) {
        $sql = "SELECT COUNT(*) FROM emprunts
                WHERE exemplaire_id = :exemplaire AND statut IN ('en_attente', 'en_cours')
                  AND ((date_debut <= :fin AND date_retour_prevue >= :debut)
                       OR (statut = 'en_cours' AND date_retour_prevue < :aujourdhui))";
        $valeurs = ['exemplaire' => $choixExemplaire, 'debut' => $debut, 'fin' => $fin, 'aujourdhui' => $aujourdhui];
        if (requete($pdo, $sql, $valeurs)->fetchColumn() > 0) {
            $erreurs['general'] = "Cet exemplaire est déjà réservé sur cette période. Choisissez un autre exemplaire ou d’autres dates.";
        }
    }

    // Tout est bon : la demande est enregistrée, « en attente » par défaut
    if (empty($erreurs)) {
        requete($pdo,
            'INSERT INTO emprunts (membre_id, exemplaire_id, date_debut, date_retour_prevue)
             VALUES (:membre, :exemplaire, :debut, :fin)',
            ['membre' => $membreId, 'exemplaire' => $choixExemplaire, 'debut' => $debut, 'fin' => $fin]
        );
        rediriger('mes-emprunts.php', "Réservation enregistrée : retrait " . formaterDateLongue($debut)
            . ", retour " . formaterDateLongue($fin) . ". Elle est en attente de validation par un bénévole.");
    }
}

// Les périodes déjà prises, exemplaire par exemplaire
$prises = requete($pdo,
    "SELECT emprunts.exemplaire_id, emprunts.date_debut, emprunts.date_retour_prevue, emprunts.statut
     FROM emprunts JOIN exemplaires ON emprunts.exemplaire_id = exemplaires.id
     WHERE exemplaires.outil_id = :id AND emprunts.statut IN ('en_attente', 'en_cours')
     ORDER BY emprunts.date_debut",
    ['id' => $id]
)->fetchAll();
$periodes = [];   // exemplaire_id => ses périodes prises
$sortis = [];     // les exemplaires sortis en ce moment
foreach ($prises as $p) {
    $periodes[$p['exemplaire_id']][] = $p;
    if ($p['statut'] === 'en_cours') {
        $sortis[] = $p['exemplaire_id'];
    }
}

// Les avis
$avis = requete($pdo,
    'SELECT avis.note, avis.commentaire, avis.date_avis, membres.pseudo
     FROM avis
     JOIN emprunts ON avis.emprunt_id = emprunts.id
         LEFT JOIN membres ON emprunts.membre_id = membres.id
     JOIN exemplaires ON emprunts.exemplaire_id = exemplaires.id
     WHERE exemplaires.outil_id = :id
     ORDER BY avis.date_avis DESC',
    ['id' => $id]
)->fetchAll();

$titre = $outil['nom'];
require __DIR__ . '/inc/header.php';
?>

<p class="petit"><a href="catalogue.php">Catalogue</a> / <a href="catalogue.php?categorie=<?= $outil['categorie_id'] ?>"><?= e($outil['categorie']) ?></a> / <?= e($outil['nom']) ?></p>

<div class="fiche">
    <div>
        <?= photoOutil($outil['photo'], $outil['nom']) ?>
        <p class="actions" style="margin-top: 16px">
            <span class="badge badge-categorie"><?= e($outil['categorie']) ?></span>
            <span class="badge badge-categorie"><?= count($exemplaires) ?> exemplaire(s)</span>
        </p>
        <h1><?= e($outil['nom']) ?></h1>
        <p><?= nl2br(e($outil['description'])) ?></p>
    </div>

    <form class="formulaire" method="post">
        <h2>Réserver</h2>
        <?php if (isset($erreurs['general'])): ?>
            <p class="message message-erreur"><?= e($erreurs['general']) ?></p>
        <?php endif; ?>

        <fieldset class="<?= classeChamp($erreurs, 'exemplaire') ?>">
            <legend>1. Choisissez un exemplaire</legend>
            <?php foreach ($exemplaires as $ex): ?>
                <label class="exemplaire">
                    <input type="radio" name="exemplaire" value="<?= $ex['id'] ?>"
                        <?= $choixExemplaire === (int) $ex['id'] || count($exemplaires) === 1 ? 'checked' : '' ?>>
                    <span class="num"><?= e($ex['numero_inventaire']) ?></span>
                    <span class="detail">
                        <?= in_array($ex['id'], $sortis) ? '<span class="badge badge-pris">Emprunté</span>' : '<span class="badge badge-dispo">Disponible</span>' ?>
                        <?php foreach ($periodes[$ex['id']] ?? [] as $p): ?>
                            <br>Pris du <?= formaterDate($p['date_debut']) ?> au <?= formaterDate($p['date_retour_prevue']) ?>
                        <?php endforeach; ?>
                    </span>
                    <?= badgeEtat($ex['etat']) ?>
                </label>
            <?php endforeach; ?>
            <?= messageErreur($erreurs, 'exemplaire') ?>
        </fieldset>

        <div class="deux-colonnes">
            <?php
            // Les deux listes de dates : le retrait et le retour
            $listes = [
                'debut' => ['texte' => '2. Retrait au local', 'dates' => $permanencesRetrait, 'choix' => $debut],
                'fin' => ['texte' => '3. Retour au local', 'dates' => $permanencesRetour, 'choix' => $fin],
            ];
            ?>
            <?php foreach ($listes as $nom => $liste): ?>
                <div class="<?= classeChamp($erreurs, $nom) ?>">
                    <label for="<?= $nom ?>"><?= $liste['texte'] ?></label>
                    <select id="<?= $nom ?>" name="<?= $nom ?>">
                        <?php foreach ($liste['dates'] as $date => $libelle): ?>
                            <option value="<?= $date ?>" <?= $date === $liste['choix'] ? 'selected' : '' ?>><?= $libelle ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= messageErreur($erreurs, $nom) ?>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="message message-info petit">
            Les outils sortent et rentrent pendant les permanences : <?= HORAIRES ?>.
            Un emprunt dure <?= DUREE_MAX_JOURS ?> jours au maximum. Un outil rendu n’est pas reprêté le jour même.
        </p>

        <?php if (isset($_SESSION['membre']) && !cotisationDeLAnnee($pdo, $_SESSION['membre']['id'])): ?>
            <!-- Lot 2 (L1) : le membre est prévenu avant de remplir le formulaire -->
            <p class="message message-erreur petit">
                Votre cotisation <?= date('Y') ?> n’est pas encore réglée : vous pourrez réserver une fois
                les <?= MONTANT_COTISATION ?> € payés au local.
            </p>
        <?php endif; ?>

        <?php if (isset($_SESSION['membre'])): ?>
            <button class="bouton bouton-orange">Envoyer ma demande</button>
        <?php else: ?>
            <a class="bouton bouton-orange" href="connexion.php">Se connecter pour réserver</a>
        <?php endif; ?>
    </form>
</div>

<section class="section" style="margin-top: 48px">
    <h2>Avis des membres
        <?php if (count($avis) > 0): ?>
            <span class="gris petit">· <?= number_format(array_sum(array_column($avis, 'note')) / count($avis), 1, ',', ' ') ?> / 5 (<?= count($avis) ?> avis)</span>
        <?php endif; ?>
    </h2>
    <?php if (count($avis) === 0): ?>
        <p class="gris">Pas encore d’avis sur cet outil.</p>
    <?php endif; ?>
    <div class="cartes-3">
        <?php foreach ($avis as $a): ?>
            <div class="encadre">
                <p><strong><?= e($a['pseudo'] ?? 'Ancien membre') ?></strong> · <?= str_repeat('★', (int) $a['note']) . str_repeat('☆', 5 - (int) $a['note']) ?></p>
                <p><?= nl2br(e($a['commentaire'])) ?></p>
                <p class="gris petit">Le <?= date('d/m/Y', strtotime($a['date_avis'])) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
