<?php
// Lot 2 (L1) : enregistrer les cotisations payées au local
// et voir qui est à jour pour l'année en cours
require __DIR__ . '/../inc/init.php';
reserveAuxBenevoles();

$anneeEnCours = (int) date('Y');
$aujourdhui = date('Y-m-d');
// On peut enregistrer l'année passée (retard), l'année en cours ou la suivante (paiement en avance)
$annees = [$anneeEnCours - 1, $anneeEnCours, $anneeEnCours + 1];

// Les valeurs du formulaire : celles envoyées, sinon celles par défaut
$membreChoisi = (int) ($_POST['membre'] ?? ($_GET['membre'] ?? 0));
$annee = (int) ($_POST['annee'] ?? $anneeEnCours);
$montant = trim($_POST['montant'] ?? (string) MONTANT_COTISATION);
$datePaiement = $_POST['date_paiement'] ?? $aujourdhui;
$moyen = $_POST['moyen'] ?? 'especes';
$erreurs = [];

$membres = requete($pdo, 'SELECT id, pseudo FROM membres ORDER BY pseudo')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!in_array($membreChoisi, array_column($membres, 'id'))) {
        $erreurs['membre'] = "Choisissez un membre.";
    }
    if (!in_array($annee, $annees)) {
        $erreurs['annee'] = "Choisissez une année de la liste.";
    }
    // La virgule est acceptée : 15,50 devient 15.50
    $montant = str_replace(',', '.', $montant);
    if (!is_numeric($montant) || $montant <= 0 || $montant > 999) {
        $erreurs['montant'] = "Le montant doit être un nombre positif (ex. : 15).";
    }
    if (!dateValide($datePaiement) || $datePaiement > $aujourdhui) {
        $erreurs['date_paiement'] = "La date de paiement doit être une date valide, aujourd’hui ou avant.";
    }
    if (!isset(MOYENS_PAIEMENT[$moyen])) {
        $erreurs['moyen'] = "Choisissez le moyen de paiement.";
    }
    // Une seule cotisation par membre et par année
    if (empty($erreurs)) {
        $sql = 'SELECT COUNT(*) FROM cotisations WHERE membre_id = :membre AND annee = :annee';
        if (requete($pdo, $sql, ['membre' => $membreChoisi, 'annee' => $annee])->fetchColumn() > 0) {
            $erreurs['membre'] = "La cotisation $annee de ce membre est déjà enregistrée.";
        }
    }

    if (empty($erreurs)) {
        requete($pdo,
            'INSERT INTO cotisations (membre_id, annee, montant, date_paiement, moyen)
             VALUES (:membre, :annee, :montant, :date, :moyen)',
            ['membre' => $membreChoisi, 'annee' => $annee, 'montant' => $montant,
             'date' => $datePaiement, 'moyen' => $moyen]
        );
        $pseudo = array_column($membres, 'pseudo', 'id')[$membreChoisi];
        rediriger('cotisations.php', "Cotisation $annee de $pseudo enregistrée.");
    }
}

// Tous les membres, avec leur cotisation de l'année en cours (ou rien : LEFT JOIN)
$liste = requete($pdo,
    'SELECT membres.id, membres.pseudo, cotisations.montant, cotisations.date_paiement, cotisations.moyen
     FROM membres
     LEFT JOIN cotisations ON cotisations.membre_id = membres.id AND cotisations.annee = :annee
     ORDER BY cotisations.id IS NULL DESC, membres.pseudo',
    ['annee' => $anneeEnCours]
)->fetchAll();

$nbAJour = 0;
foreach ($liste as $m) {
    if ($m['date_paiement'] !== null) {
        $nbAJour++;
    }
}

$titre = 'Cotisations';
require __DIR__ . '/../inc/header.php';
?>

<h1>Cotisations</h1>

<div class="compteurs">
    <div class="compteur"><span class="gris">Membres</span><strong><?= count($liste) ?></strong></div>
    <div class="compteur"><span class="gris">À jour pour <?= $anneeEnCours ?></span><strong><?= $nbAJour ?></strong></div>
    <div class="compteur compteur-retard"><span>Non réglées</span><strong><?= count($liste) - $nbAJour ?></strong></div>
</div>

<h2>Enregistrer un paiement</h2>
<?php if (!empty($erreurs)): ?>
    <p class="message message-erreur">Le paiement n’a pas été enregistré : corrigez les champs en rouge.</p>
<?php endif; ?>

<form class="formulaire" method="post" style="margin-bottom: 32px">
    <div class="deux-colonnes">
        <div class="<?= classeChamp($erreurs, 'membre') ?>">
            <label for="membre">Membre</label>
            <select id="membre" name="membre">
                <option value="0">Choisir…</option>
                <?php foreach ($membres as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= (int) $m['id'] === $membreChoisi ? 'selected' : '' ?>><?= e($m['pseudo']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($erreurs, 'membre') ?>
        </div>
        <div class="<?= classeChamp($erreurs, 'annee') ?>">
            <label for="annee">Année payée</label>
            <select id="annee" name="annee">
                <?php foreach ($annees as $a): ?>
                    <option value="<?= $a ?>" <?= $a === $annee ? 'selected' : '' ?>><?= $a ?></option>
                <?php endforeach; ?>
            </select>
            <?= messageErreur($erreurs, 'annee') ?>
        </div>
        <div class="<?= classeChamp($erreurs, 'montant') ?>">
            <label for="montant">Montant (€)</label>
            <input type="text" id="montant" name="montant" value="<?= e($montant) ?>" maxlength="6" required>
            <?= messageErreur($erreurs, 'montant') ?>
        </div>
        <div class="<?= classeChamp($erreurs, 'date_paiement') ?>">
            <label for="date_paiement">Date du paiement</label>
            <input type="date" id="date_paiement" name="date_paiement" value="<?= e($datePaiement) ?>" max="<?= $aujourdhui ?>" required>
            <?= messageErreur($erreurs, 'date_paiement') ?>
        </div>
    </div>

    <fieldset class="<?= classeChamp($erreurs, 'moyen') ?>">
        <legend>Moyen de paiement</legend>
        <div class="radios">
            <?php foreach (MOYENS_PAIEMENT as $valeur => $texte): ?>
                <label><input type="radio" name="moyen" value="<?= $valeur ?>" <?= $valeur === $moyen ? 'checked' : '' ?>> <?= $texte ?></label>
            <?php endforeach; ?>
        </div>
        <?= messageErreur($erreurs, 'moyen') ?>
    </fieldset>

    <button class="bouton bouton-orange">Enregistrer le paiement</button>
</form>

<h2>Cotisations <?= $anneeEnCours ?></h2>
<div class="tableau-boite">
    <table>
        <tr><th>Membre</th><th>Cotisation <?= $anneeEnCours ?></th><th>Payée le</th><th>Montant</th><th>Moyen</th></tr>
        <?php foreach ($liste as $m): ?>
            <tr>
                <td><strong><?= e($m['pseudo']) ?></strong></td>
                <?php if ($m['date_paiement'] !== null): ?>
                    <td><span class="badge badge-dispo">À jour</span></td>
                    <td><?= formaterDate($m['date_paiement']) ?></td>
                    <td><?= number_format($m['montant'], 2, ',', ' ') ?> €</td>
                    <td><?= MOYENS_PAIEMENT[$m['moyen']] ?></td>
                <?php else: ?>
                    <td><span class="badge badge-retard">Non réglée</span></td>
                    <td colspan="3"><a href="cotisations.php?membre=<?= $m['id'] ?>">Enregistrer son paiement</a></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require __DIR__ . '/../inc/footer.php'; ?>
