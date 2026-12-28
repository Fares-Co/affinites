<?php
// src/Controller/FormController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Formulaire d'inscription et recherche de tuteurs (TP précédent, sans Twig).
 */
class FormController
{
    private const COMPETENCES = [
        'web' => 'Développement web', 'java' => 'Java', 'devops' => 'DevOps',
        'cyber' => 'Cybersécurité', 'data' => 'Data / IA',
    ];

    private const LANGUES = [
        'fr' => 'Français', 'en' => 'Anglais', 'es' => 'Espagnol',
        'al' => 'Allemand', 'br' => 'Breton',
    ];

    private const SECTEURS = [
        'banque' => 'Banque / Assurance', 'industrie' => 'Industrie', 'sante' => 'Santé',
        'numerique' => 'Services numériques', 'administration' => 'Administration',
    ];

    private const CIVILITES = ['M' => 'M.', 'Mme' => 'Mme'];

    // Q.24 : un peu de CSS, partage par toutes les pages
    private const CSS = <<<CSS
        <style>
            body { font-family: system-ui, sans-serif; margin: 2rem; max-width: 50rem; }
            label { display: inline-block; }
            form p { margin: .8rem 0 .2rem; font-weight: bold; }
            input[type=text], input[type=email], input[type=number],
            input[type=date], select, textarea { padding: .3rem; margin: .15rem 0; }
            .erreurs { border: 1px solid #c00; background: #fee; color: #c00;
                       padding: .5rem 1rem; border-radius: 4px; }
            table { border-collapse: collapse; margin-top: 1rem; }
            th, td { border: 1px solid #999; padding: .4rem .8rem; text-align: left; }
            th { background: #eee; }
            button { margin-top: 1rem; padding: .4rem 1rem; }
        </style>
        CSS;

    // Affiche le formulaire vide
    #[Route('/tuteur/nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return new Response($this->formulaire());
    }

    // Vérifie les données reçues, puis redirige vers le récapitulatif
    #[Route('/tuteur/enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        $civilite    = $request->request->get('civilite', '');
        $nom         = trim($request->request->get('nom', ''));
        $prenom      = trim($request->request->get('prenom', ''));
        $email       = trim($request->request->get('email', ''));
        $secteur     = $request->request->get('secteur', '');
        $competences = $request->request->all('competences');
        $langues     = $request->request->all('langues');
        $max         = $request->request->get('max_stagiaires', '');

        // Q.17 : validation cote serveur
        $erreurs = [];

        if ($nom === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }

        if ($prenom === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }

        if ($email === '') {
            $erreurs[] = "L'email est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'email n'est pas valide.";
        }

        if (!array_key_exists($civilite, self::CIVILITES)) {
            $erreurs[] = 'La civilité sélectionnée est invalide.';
        }

        if (!array_key_exists($secteur, self::SECTEURS)) {
            $erreurs[] = "Le secteur d'activité sélectionné est invalide.";
        }

        if (empty($competences)) {
            $erreurs[] = 'Veuillez cocher au moins une compétence.';
        } elseif (!empty(array_diff($competences, array_keys(self::COMPETENCES)))) {
            $erreurs[] = 'Une des compétences reçues est invalide.';
        }

        if (!empty(array_diff($langues, array_keys(self::LANGUES)))) {
            $erreurs[] = 'Une des langues reçues est invalide.';
        }

        // filter_var + FILTER_VALIDATE_INT : le champ number arrive en string
        $maxInt = filter_var($max, FILTER_VALIDATE_INT);
        if ($maxInt === false || $maxInt < 1 || $maxInt > 5) {
            $erreurs[] = 'Le nombre de stagiaires doit être un entier compris entre 1 et 5.';
        }

        // Q.19 : on reaffiche le formulaire avec les erreurs ET les valeurs deja saisies
        if (!empty($erreurs)) {
            return new Response($this->formulaire($request->request->all(), $erreurs));
        }

        // Q.21 : redirection apres POST (pattern PRG) pour qu'un F5 ne reposte pas les donnees
        $request->getSession()->set('recap', $request->request->all());

        return new RedirectResponse('/tuteur/recapitulatif');
    }

    // Affiche les données gardées dans la session par enregistrer()
    #[Route('/tuteur/recapitulatif', methods: ['GET'])]
    public function recapitulatif(Request $request): Response
    {
        $donnees = $request->getSession()->get('recap', []);

        if (empty($donnees)) {
            return new RedirectResponse('/tuteur/nouveau');
        }

        $competences = $donnees['competences'] ?? [];
        $langues     = $donnees['langues'] ?? [];

        // Q.20 : on affiche les libelles, pas les codes
        $libellesComp = implode(', ', array_map(fn ($c) => self::COMPETENCES[$c] ?? $c, $competences));
        $libellesLang = implode(', ', array_map(fn ($l) => self::LANGUES[$l] ?? $l, $langues));

        $lignes = '';
        foreach ([
            'Civilité'              => self::CIVILITES[$donnees['civilite'] ?? ''] ?? '',
            'Nom'                   => $donnees['nom'] ?? '',
            'Prénom'                => $donnees['prenom'] ?? '',
            'Email'                 => $donnees['email'] ?? '',
            "Secteur d'activité"    => self::SECTEURS[$donnees['secteur'] ?? ''] ?? '',
            'Compétences'           => $libellesComp,
            'Langues parlées'       => $libellesLang,
            'Nombre de stagiaires'  => $donnees['max_stagiaires'] ?? '',
            'Disponible à partir du'=> $donnees['disponible'] ?? '',
            'Commentaire'           => $donnees['commentaire'] ?? '',
        ] as $label => $valeur) {
            $lignes .= '<tr><th>' . $label . '</th><td>' . htmlspecialchars((string) $valeur) . '</td></tr>';
        }

        $css = self::CSS;

        return new Response(<<<HTML
            <!DOCTYPE html>
            <html lang="fr">
            <head><meta charset="UTF-8"><title>Récapitulatif</title>$css</head>
            <body>
                <h1>Récapitulatif</h1>
                <p>Le tuteur a bien été enregistré.</p>
                <table>$lignes</table>
                <p><a href="/tuteur/nouveau">Nouvelle inscription</a></p>
            </body>
            </html>
            HTML);
    }

    /**
     * Q.18 : une seule methode genere le formulaire, utilisee par nouveau() et enregistrer().
     */
    private function formulaire(array $valeurs = [], array $erreurs = []): string
    {
        $radios = '';
        foreach (self::CIVILITES as $code => $libelle) {
            $coche = ($valeurs['civilite'] ?? '') === $code ? 'checked' : '';
            $radios .= "<label><input type=\"radio\" name=\"civilite\" value=\"$code\" id=\"civ-$code\" $coche> $libelle</label> ";
        }

        $options = '';
        foreach (self::SECTEURS as $code => $libelle) {
            $sel = ($valeurs['secteur'] ?? '') === $code ? 'selected' : '';
            $options .= "<option value=\"$code\" $sel>$libelle</option>";
        }

        $cases = '';
        foreach (self::COMPETENCES as $code => $libelle) {
            $coche = in_array($code, $valeurs['competences'] ?? [], true) ? 'checked' : '';
            $cases .= "<label><input type=\"checkbox\" name=\"competences[]\" value=\"$code\" $coche> $libelle</label><br>";
        }

        $opLangues = '';
        foreach (self::LANGUES as $code => $libelle) {
            $sel = in_array($code, $valeurs['langues'] ?? [], true) ? 'selected' : '';
            $opLangues .= "<option value=\"$code\" $sel>$libelle</option>";
        }

        $msgErreurs = '';
        if (!empty($erreurs)) {
            $items = '';
            foreach ($erreurs as $e) {
                $items .= '<li>' . htmlspecialchars($e) . '</li>';
            }
            $msgErreurs = "<div class=\"erreurs\"><strong>Veuillez corriger :</strong><ul>$items</ul></div>";
        }

        // Q.6 : htmlspecialchars sur toute donnee reaffichee (protection XSS)
        $nom         = htmlspecialchars($valeurs['nom'] ?? '');
        $prenom      = htmlspecialchars($valeurs['prenom'] ?? '');
        $email       = htmlspecialchars($valeurs['email'] ?? '');
        $max         = htmlspecialchars($valeurs['max_stagiaires'] ?? '');
        $dispo       = htmlspecialchars($valeurs['disponible'] ?? '');
        $commentaire = htmlspecialchars($valeurs['commentaire'] ?? '');
        $css         = self::CSS;

        return <<<HTML
            <!DOCTYPE html>
            <html lang="fr">
            <head><meta charset="UTF-8"><title>Nouveau tuteur</title>$css</head>
            <body>
                <h1>Inscription d'un tuteur</h1>
                $msgErreurs
                <form action="/tuteur/enregistrer" method="post">
                    <p>Civilité :</p>
                    $radios

                    <p>Identité :</p>
                    <label>Nom : <input type="text" name="nom" value="$nom" required></label><br>
                    <label>Prénom : <input type="text" name="prenom" value="$prenom" required></label><br>
                    <label>Email : <input type="email" name="email" value="$email" required></label><br>

                    <p>Secteur d'activité de l'entreprise :</p>
                    <select name="secteur">$options</select>

                    <p>Domaines de compétence :</p>
                    $cases

                    <p>Langues parlées :</p>
                    <select name="langues[]" multiple size="5">$opLangues</select>

                    <p>Encadrement :</p>
                    <label>Nombre maximum de stagiaires :
                        <input type="number" name="max_stagiaires" min="1" max="5" value="$max">
                    </label><br>
                    <label>Disponible à partir du :
                        <input type="date" name="disponible" value="$dispo">
                    </label><br>

                    <p>Commentaire :</p>
                    <textarea name="commentaire" rows="4" cols="40">$commentaire</textarea><br>

                    <button type="submit">Enregistrer</button>
                </form>
            </body>
            </html>
            HTML;
    }

    /**
     * Q.22 et Q.23 : le formulaire de recherche ne modifie rien cote serveur -> methode GET.
     */
    #[Route('/search_tuteur', methods: ['GET'])]
    public function rechercher(): Response
    {
        $cases = '';
        foreach (self::COMPETENCES as $code => $libelle) {
            $cases .= "<label><input type=\"checkbox\" name=\"competences[]\" value=\"$code\"> $libelle</label><br>";
        }

        $opLangues = '';
        foreach (self::LANGUES as $code => $libelle) {
            $opLangues .= "<option value=\"$code\">$libelle</option>";
        }

        $css = self::CSS;

        return new Response(<<<HTML
            <!DOCTYPE html>
            <html lang="fr">
            <head><meta charset="UTF-8"><title>Recherche de tuteurs</title>$css</head>
            <body>
                <h1>Recherche d'un tuteur</h1>
                <form action="/verify_tuteur" method="get">
                    <label>Nom : <input type="text" name="nom"></label>

                    <p>Compétences :</p>
                    $cases

                    <p>Langues parlées :</p>
                    <select name="langues[]" multiple size="5">$opLangues</select><br>

                    <button type="submit">Rechercher</button>
                </form>
            </body>
            </html>
            HTML);
    }

    // Affiche les tuteurs qui correspondent aux critères de recherche
    #[Route('/verify_tuteur', methods: ['GET'])]
    public function verify(Request $request): Response
    {
        // En GET, les parametres sont dans la query string ($_GET) et non dans $_POST
        $nom         = trim($request->query->get('nom', ''));
        $competences = $request->query->all('competences');
        $langues     = $request->query->all('langues');

        $tuteurs = [
            ['nom' => 'Johnson', 'prenom' => 'Paul',
                'competences' => ['java', 'devops'], 'langues' => ['fr', 'en']],
            ['nom' => 'Walberg', 'prenom' => 'Mark',
                'competences' => ['web', 'cyber'], 'langues' => ['en']],
            ['nom' => 'Le Gall', 'prenom' => 'Maëlle',
                'competences' => ['data', 'java', 'cyber'], 'langues' => ['fr', 'br', 'en']],
        ];

        $resultats = [];
        foreach ($tuteurs as $t) {
            // un critere laisse vide ne filtre rien
            if ($nom !== '' && stripos($t['nom'], $nom) === false) {
                continue;
            }
            // toutes les competences cochees doivent etre possedees
            if (!empty($competences) && !empty(array_diff($competences, $t['competences']))) {
                continue;
            }
            // au moins une des langues selectionnees
            if (!empty($langues) && empty(array_intersect($langues, $t['langues']))) {
                continue;
            }
            $resultats[] = $t;
        }

        $css = self::CSS;

        if (empty($resultats)) {
            return new Response(<<<HTML
                <!DOCTYPE html>
                <html lang="fr">
                <head><meta charset="UTF-8"><title>Résultats</title>$css</head>
                <body>
                    <h1>Résultats</h1>
                    <p>Aucun tuteur ne correspond à vos critères.</p>
                    <p><a href="/search_tuteur">Nouvelle recherche</a></p>
                </body>
                </html>
                HTML);
        }

        $lignes = '';
        foreach ($resultats as $t) {
            $comp = implode(', ', array_map(fn ($c) => self::COMPETENCES[$c] ?? $c, $t['competences']));
            $lang = implode(', ', array_map(fn ($l) => self::LANGUES[$l] ?? $l, $t['langues']));

            $lignes .= '<tr>'
                . '<td>' . htmlspecialchars($t['prenom']) . '</td>'
                . '<td>' . htmlspecialchars($t['nom']) . '</td>'
                . '<td>' . htmlspecialchars($comp) . '</td>'
                . '<td>' . htmlspecialchars($lang) . '</td>'
                . '</tr>';
        }

        return new Response(<<<HTML
            <!DOCTYPE html>
            <html lang="fr">
            <head><meta charset="UTF-8"><title>Résultats</title>$css</head>
            <body>
                <h1>Résultats</h1>
                <table>
                    <tr><th>Prénom</th><th>Nom</th><th>Compétences</th><th>Langues</th></tr>
                    $lignes
                </table>
                <p><a href="/search_tuteur">Nouvelle recherche</a></p>
            </body>
            </html>
            HTML);
    }
}
