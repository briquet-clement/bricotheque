<?php
// les règles de l'association et les fonctions
// utilisées par plusieurs pages (écrites une seule fois)

// Les règles
const DUREE_MAX_JOURS = 14;               // 14 jours maximum
const MAX_EMPRUNTS_EN_COURS = 3;          // 3 réservations ou emprunts en cours
const PHOTO_TAILLE_MAX = 2 * 1024 * 1024; // taille de 2 Mo
const OUTILS_PAR_PAGE = 8;                // pagination du catalogue
const MAX_TENTATIVES = 3;                 // connexion : 3 essais...
const MINUTES_BLOCAGE = 15;               // ... puis 15 minutes d'attente

// Les permanences : 3 = mercredi, 6 = samedi
const JOURS_PERMANENCE = [3, 6];
const HORAIRES = 'mercredi 17 h – 19 h et samedi 10 h – 12 h';

const JOURS = [1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
const MOIS = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
    'août', 'septembre', 'octobre', 'novembre', 'décembre'];

// Les états d'un exemplaire et les statuts d'un emprunt, avec leur texte
const ETATS = ['neuf' => 'Neuf', 'bon' => 'Bon état', 'use' => 'Usé'];
const STATUTS = ['en_attente' => 'En attente', 'en_cours' => 'En cours', 'rendu' => 'Rendu', 'annule' => 'Annulé'];

// Lot 2 (L1) : la cotisation annuelle, payée au local
const MONTANT_COTISATION = 15;
const MOYENS_PAIEMENT = ['especes' => 'Espèces', 'cheque' => 'Chèque'];
// Lot 2 (L3) : le constat fait par le bénévole au retour d'un outil
const CONSTATS_RETOUR = ['identique' => 'Identique', 'abime' => 'Abîmé', 'incomplet' => 'Incomplet'];
// Lot 2 (L4) : les durées proposées pour un atelier (en minutes)
const DUREES_ATELIER = [60, 90, 120, 150, 180, 240];
const PLACES_MAX_ATELIER = 30;

// Base de données, pages et messages
// Prépare et exécute une requête, puis renvoie le résultat.
function requete(PDO $pdo, string $sql, array $valeurs = []): PDOStatement
{
    $requete = $pdo->prepare($sql);
    $requete->execute($valeurs);
    return $requete;
}
// Protège l'affichage d'un texte (contre la faille XSS)
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '');
}
// Envoie vers une autre page, avec un message affiché une seule fois.
// $type : 'ok' (vert) ou 'erreur' (rouge)
function rediriger(string $page, string $message = '', string $type = 'ok'): void
{
    if ($message !== '') {
        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header('Location: ' . $page);
    exit;
}
// En haut des pages réservées aux membres connectés (un bénévole aussi).
function reserveAuxMembres(string $racine = ''): void
{
    if (!isset($_SESSION['membre'])) {
        rediriger($racine . 'connexion.php', "Connectez-vous pour accéder à cette page.", 'erreur');
    }
}
// En haut de chaque page du dossier admin/ (F9). Le contrôle se fait
// sur le serveur : connaître l'adresse de la page ne suffit pas.
function reserveAuxBenevoles(): void
{
    reserveAuxMembres('../');
    if (!estBenevole()) {
        rediriger('../index.php', "Cet espace est réservé aux bénévoles.", 'erreur');
    }
}
// Le membre connecté est-il bénévole ?
function reserveAuxAdmins(): void {
    reserveAuxBenevoles();
    if (!estAdmin()) {
        rediriger('membres.php', "La gestion des comptes est réservée aux administrateurs.", 'erreur');
    }
}
function estBenevole(): bool {
    return isset($_SESSION['membre']) && ($_SESSION['membre']['est_benevole'] || $_SESSION['membre']['est_admin']);
}
// Le membre connecté est-il administrateur ?
function estAdmin(): bool {
    return isset($_SESSION['membre']) && $_SESSION['membre']['est_admin'];
}
// Lot 2 (L1) : la cotisation de l'année en cours d'un membre.
// Renvoie la ligne de la table cotisations, ou false si elle n'est pas payée.
function cotisationDeLAnnee(PDO $pdo, int $membreId): array|false
{
    return requete($pdo,
        'SELECT * FROM cotisations WHERE membre_id = :membre AND annee = :annee',
        ['membre' => $membreId, 'annee' => (int) date('Y')]
    )->fetch();
}
// Une date 'AAAA-MM-JJ' envoyée par un formulaire est-elle une vraie date ?
// (le 31/02 est refusé : la date relue ne serait plus la même)
function dateValide(string $date): bool
{
    $t = strtotime($date);
    return $t !== false && date('Y-m-d', $t) === $date;
}

// Formulaires
// La classe d'un champ de formulaire : 'champ', ou 'champ erreur' (bordure rouge)
function classeChamp(array $erreurs, string $nom): string
{
    return isset($erreurs[$nom]) ? 'champ erreur' : 'champ';
}
// Le message d'erreur sous un champ, ou rien s'il n'y a pas d'erreur
function messageErreur(array $erreurs, string $nom): string
{
    return isset($erreurs[$nom]) ? '<p class="texte-erreur">' . $erreurs[$nom] . '</p>' : '';
}

// au moins 8 caractères, dont un chiffre.
// On retire tous les chiffres : si le texte n'a pas changé, il n'y en avait aucun.
function motDePasseValide(string $mdp): bool
{
    $sansChiffres = str_replace(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], '', $mdp);
    return mb_strlen($mdp) >= 8 && $sansChiffres !== $mdp;
}
// Vérifie le pseudo et l'e-mail d'un compt
// $membreId : le membre qui modifie son profil (0 à l'inscription),
// pour ne pas le comparer à lui-même. Renvoie les erreurs trouvées.
function verifierCompte(PDO $pdo, string $pseudo, string $email, int $membreId = 0): array
{
    $erreurs = [];
    $sql = 'SELECT COUNT(*) FROM membres WHERE pseudo = :valeur AND id != :id';
    if (mb_strlen($pseudo) < 3 || mb_strlen($pseudo) > 30) {
        $erreurs['pseudo'] = "Le pseudo doit faire de 3 à 30 caractères.";
    } elseif (requete($pdo, $sql, ['valeur' => $pseudo, 'id' => $membreId])->fetchColumn() > 0) {
        $erreurs['pseudo'] = "Ce pseudo est déjà utilisé. Essayez-en un autre.";
    }

    $sql = 'SELECT COUNT(*) FROM membres WHERE email = :valeur AND id != :id';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = "L’adresse e-mail n’est pas valide.";
    } elseif (requete($pdo, $sql, ['valeur' => $email, 'id' => $membreId])->fetchColumn() > 0) {
        $erreurs['email'] = "Un compte existe déjà avec cette adresse.";
    }
    return $erreurs;
}
// Vérifie un nouveau numéro d'inventaire. Renvoie l'erreur, ou '' s'il est correct.
function verifierNumero(PDO $pdo, string $numero): string
{
    if ($numero === '' || mb_strlen($numero) > 20) {
        return "Le numéro d’inventaire est obligatoire (20 caractères au plus).";
    }
    $sql = 'SELECT COUNT(*) FROM exemplaires WHERE numero_inventaire = :numero';
    if (requete($pdo, $sql, ['numero' => $numero])->fetchColumn() > 0) {
        return "Ce numéro d’inventaire existe déjà.";
    }
    return '';
}
// Les boutons radio de l'état d'un exemplaire (neuf, bon, usé)
function champEtat(string $etat, array $erreurs): string
{
    $html = '<fieldset class="' . classeChamp($erreurs, 'etat') . '">'
        . '<legend>État (visible par les membres)</legend><div class="radios">';
    foreach (ETATS as $valeur => $texte) {
        $coche = $valeur === $etat ? 'checked' : '';
        $html .= '<label><input type="radio" name="etat" value="' . $valeur . '" ' . $coche . '> ' . $texte . '</label>';
    }
    return $html . '</div>' . messageErreur($erreurs, 'etat') . '</fieldset>';
}
// Dates et permanences
// 2026-12-09' devient 'mer. 09/12/2026'
function formaterDate(?string $date): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $t = strtotime($date);
    return mb_substr(JOURS[(int) date('N', $t)], 0, 3) . '. ' . date('d/m/Y', $t);
}
// '2026-12-09' devient 'mercredi 9 décembre'
function formaterDateLongue(string $date): string
{
    $t = strtotime($date);
    return JOURS[(int) date('N', $t)] . ' ' . date('j', $t) . ' ' . MOIS[(int) date('n', $t)];
}
// Les permanences des prochains jours, à partir d'aujourd'hui.
// Renvoie un tableau 'AAAA-MM-JJ' => 'mercredi 9 décembre'
function prochainesPermanences(int $nbJours): array
{
    $permanences = [];
    for ($i = 0; $i <= $nbJours; $i++) {
        $date = date('Y-m-d', strtotime("+$i day"));
        if (in_array((int) date('N', strtotime($date)), JOURS_PERMANENCE)) {
            $permanences[$date] = formaterDateLongue($date);
        }
    }
    return $permanences;
}
// Lot 2 (L4) : '2026-12-19 10:00:00' devient 'samedi 19 décembre 2026 à 10 h 00'
function formaterDateHeure(string $dateHeure): string
{
    $t = strtotime($dateHeure);
    return formaterDateLongue($dateHeure) . ' ' . date('Y', $t) . ' à ' . date('G', $t) . ' h ' . date('i', $t);
}
// Lot 2 (L4) : 90 devient '1 h 30', 120 devient '2 h', 45 devient '45 min'
function formaterDuree(int $minutes): string
{
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    $reste = $minutes % 60;
    return intdiv($minutes, 60) . ' h' . ($reste > 0 ? ' ' . str_pad($reste, 2, '0', STR_PAD_LEFT) : '');
}
// Le nombre de jours entre deux dates 'AAAA-MM-JJ'
function nbJoursEntre(string $debut, string $fin): int
{
    return (int) round((strtotime($fin) - strtotime($debut)) / 86400);
}
// un emprunt est en retard s'il est en cours et que sa date de
// retour prévue est passée. Renvoie le nombre de jours de retard, ou 0.
function joursDeRetard(array $emprunt): int
{
    $aujourdhui = date('Y-m-d');
    if ($emprunt['statut'] === 'en_cours' && $emprunt['date_retour_prevue'] < $aujourdhui) {
        return nbJoursEntre($emprunt['date_retour_prevue'], $aujourdhui);
    }
    return 0;
}
// Affichage
// Le badge du statut d'un emprunt (couleur selon le statut)
function badgeStatut(array $emprunt): string
{
    $retard = joursDeRetard($emprunt);
    if ($retard > 0) {
        return '<span class="badge badge-retard">En retard · ' . $retard . ' j</span>';
    }
    return '<span class="badge badge-' . $emprunt['statut'] . '">' . STATUTS[$emprunt['statut']] . '</span>';
}
// Le badge affichant le rôle d'un membre : administrateur, bénévole ou aucun
function badgeRole(array $membre): string {
    if ($membre['est_admin']) {
        return '<span class="badge badge-admin">Administrateur</span>';
    }
    if ($membre['est_benevole']) {
        return '<span class="badge badge-en_attente">Bénévole</span>';
    }
    return '';
}
// Lot 2 (L3) : le badge du constat au retour (identique, abîmé, incomplet)
function badgeConstat(string $constat): string
{
    $classes = ['identique' => 'badge-dispo', 'abime' => 'badge-retard', 'incomplet' => 'badge-pris'];
    return '<span class="badge ' . $classes[$constat] . '">' . CONSTATS_RETOUR[$constat] . '</span>';
}
// Le badge de l'état d'un exemplaire (neuf, bon, usé)
function badgeEtat(string $etat): string
{
    return '<span class="badge badge-' . $etat . '">' . ETATS[$etat] . '</span>';
}
// La photo d'un outil, ou un cadre vide s'il n'y en a pas encore
function photoOutil(?string $photo, string $nom): string
{
    if ($photo !== null && $photo !== '' && file_exists(__DIR__ . '/../uploads/' . $photo)) {
        return '<img class="photo" src="uploads/' . e($photo) . '" alt="' . e($nom) . '">';
    }
    return '<div class="photo photo-vide">Photo à venir</div>';
}

// Photos
// Vérifie une photo envoyée par formulaire.
// Renvoie un message d'erreur, ou '' si la photo est correcte.
function verifierPhoto(array $fichier): string
{
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return "La photo n'a pas pu être envoyée.";
    }
    if ($fichier['size'] > PHOTO_TAILLE_MAX) {
        return "La photo dépasse 2 Mo.";
    }
    // getimagesize() lit vraiment le fichier : un faux .jpg est refusé
    $infos = getimagesize($fichier['tmp_name']);
    if ($infos === false || !in_array($infos['mime'], ['image/jpeg', 'image/png', 'image/webp'])) {
        return "La photo doit être une image JPG, PNG ou WebP.";
    }
    return '';
}
// Enregistre une photo déjà vérifiée dans uploads/ et renvoie son nom.
// Le nom est fabriqué par le site : jamais celui envoyé par le visiteur.
function enregistrerPhoto(array $fichier): string
{
    $extension = match (getimagesize($fichier['tmp_name'])['mime']) {
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg',
    };
    $nom = 'outil-' . date('YmdHis') . '-' . rand(1000, 9999) . '.' . $extension;
    move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../uploads/' . $nom);
    return $nom;
}
