<?php
// src/Controller/ProfilController.php
namespace App\Controller;

use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Gère les profils : liste, fiche, création, modification et page Découvrir.
 */
class ProfilController extends AbstractController {
    /**
     * Liste les profils actifs, avec un filtre par ville et par pseudo.
     */
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response{
        $ville  = trim($request->query->get('ville', ''));
        $pseudo = trim($request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville'   => $ville,
            'pseudo'  => $pseudo,
        ]);
    }

    /**
     * Affiche la fiche d'un profil et sa relation avec le profil courant :
     * cœur envoyé, cœur reçu ou match.
     */
    #[Route('/profils/{id<\d+>}', name: 'profil_show',  methods: ['GET'])]
    public function show( int $id, ProfilRepository $repo, Request $request, CoeurRepository $coeur): Response{
        $envoye =false;
        $recu = false;
        $profil = $repo->find($id);
        if ($profil == null){
            throw $this->createNotFoundException('Profil introuvable');
        }
        // Sans profil courant, $envoye et $recu restent à false
        $moi = $this->profilCourant($request, $repo);
        if($moi){
            $envoye = $coeur->findOneBy(['emetteur'=>$moi , 'destinataire'=>$profil]) !== null;
            $recu = $coeur->findOneBy(['emetteur'=>$profil , 'destinataire'=>$moi]) !== null;
        }
        // Un match, c'est un cœur dans les deux sens
        $match = $recu && $envoye;
        return $this->render('profil/show.html.twig', ['profil' => $profil, 'moi'=> $moi, 'envoye' => $envoye, 'recu'=>$recu, 'match' => $match]);
    }

    /**
     * Affiche le formulaire de création (GET) et enregistre le profil (POST).
     * En cas d'erreur, le formulaire est réaffiché avec les valeurs saisies.
     */
    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $erreurs = [];
        $valeurs = [];

        if ($request->isMethod('POST')) {
            // Le jeton prouve que la demande vient bien de notre formulaire
            if (!$this->isCsrfTokenValid('profil_nouveau',
                $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }
            $valeurs = $request->request->all();

            $pseudo      = trim($valeurs['pseudo'] ?? '');
            $dateSaisie  = trim($valeurs['dateNaissance'] ?? '');
            $ville       = trim($valeurs['ville'] ?? '');
            $description = trim($valeurs['description'] ?? '');

            // pseudo
            if ($pseudo === '') {
                $erreurs[] = 'Le pseudo est obligatoire';
            } elseif (mb_strlen($pseudo) > 50) {
                $erreurs[] = 'Le pseudo ne doit pas dépasser 50 caractères';
            } elseif ($repo->findOneBy(['pseudo' => $pseudo]) !== null) {
                $erreurs[] = 'Ce pseudo est déjà utilisé';
            }

            // ville
            if ($ville === '') {
                $erreurs[] = 'La ville est obligatoire';
            } elseif (mb_strlen($ville) > 100) {
                $erreurs[] = 'La ville ne doit pas dépasser 100 caractères';
            }

            // description
            if ($description === '') {
                $erreurs[] = 'La présentation est obligatoire';
            }

            // date
            // On compare avec la saisie, car PHP transforme le 31/02 en 03/03 sans erreur
            $dateNaissance = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateSaisie);

            if ( $dateNaissance === false || $dateNaissance->format('Y-m-d') !== $dateSaisie ) {
                $erreurs[] = 'La date de naissance est invalide';
            } elseif ($dateNaissance > new \DateTimeImmutable('today -18 years')) {
                $erreurs[] = 'Vous devez avoir au moins 18 ans';
            }

            if ($erreurs == null) {
                $profil = new Profil();
                $profil->setPseudo($pseudo);
                $profil->setDateNaissance($dateNaissance);
                $profil->setVille($ville);
                $profil->setDescription($description);

                $em->persist($profil);
                $em->flush();
                $this->addFlash('success', 'Profil créé avec succès');
                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }
        return $this->render('profil/formulaire.html.twig', [
                'titre' => 'Nouveau Profil',
                'valeurs' => $valeurs,
                'erreurs' => $erreurs,
                'action' => 'profil_nouveau',
                'parametres' => [],
                'token_id' => 'profil_nouveau'
            ]);
    }

    /**
     * Modifie un profil existant. Même fonctionnement que nouveau(), mais le
     * formulaire est prérempli avec les valeurs actuelles.
     */
    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response{
        $profil = $repo->find($id);

        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }
        $valeurs = [
            'pseudo'        => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
            'ville'         => $profil->getVille(),
            'description'   => $profil->getDescription(),
        ];

        $erreurs = [];

        if ($request->isMethod('POST')) {
            // Le jeton prouve que la demande vient bien de notre formulaire
            if (!$this->isCsrfTokenValid('profil_modifier_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $valeurs = $request->request->all();

            $pseudo      = trim($valeurs['pseudo'] ?? '');
            $dateSaisie  = trim($valeurs['dateNaissance'] ?? '');
            $ville       = trim($valeurs['ville'] ?? '');
            $description = trim($valeurs['description'] ?? '');

            // pseudo
            if ($pseudo === '') {
                $erreurs[] = 'Le pseudo est obligatoire';
            } elseif (mb_strlen($pseudo) > 50) {
                $erreurs[] = 'Le pseudo ne doit pas dépasser 50 caractères';
            } else {
                $existant = $repo->findOneBy(['pseudo' => $pseudo]);
                // Garder son propre pseudo est permis, prendre celui d'un autre non
                if ($existant !== null && $existant->getId() !== $profil->getId()) {
                    $erreurs[] = 'Ce pseudo est déjà utilisé';
                }
            }

            // ville
            if ($ville === '') {
                $erreurs[] = 'La ville est obligatoire';
            } elseif (mb_strlen($ville) > 100) {
                $erreurs[] = 'La ville ne doit pas dépasser 100 caractères';
            }

            // description
            if ($description === '') {
                $erreurs[] = 'La présentation est obligatoire';
            }

            // date
            // On compare avec la saisie, car PHP transforme le 31/02 en 03/03 sans erreur
            $dateNaissance = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateSaisie);

            if ( $dateNaissance === false || $dateNaissance->format('Y-m-d') !== $dateSaisie ) {
                $erreurs[] = 'La date de naissance est invalide';
            } elseif ($dateNaissance > new \DateTimeImmutable('today -18 years')) {
                $erreurs[] = 'Vous devez avoir au moins 18 ans';
            }

            if (empty($erreurs)) {
                $profil->setPseudo($pseudo);
                $profil->setDateNaissance($dateNaissance);
                $profil->setVille($ville);
                $profil->setDescription($description);

                $em->flush();

                $this->addFlash('success', 'Profil modifié avec succès');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre'      => 'Modifier le profil',
            'valeurs'    => $valeurs,
            'erreurs'    => $erreurs,
            'action'     => 'profil_modifier',
            'parametres' => ['id' => $id],
            'token_id'   => 'profil_modifier_' . $id,
        ]);
    }

    
    /**
     * Retourne le profil choisi dans la session, ou null s'il n'y en a pas
     * (ou s'il n'est plus actif). La même méthode existe dans CoeurController :
     * un service permettrait de ne l'écrire qu'une fois.
     */
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil{
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;
        return ($profil && $profil->isActif()) ? $profil : null;
    }

    /**
     * Propose des profils au profil courant, avec des filtres par ville et par âge.
     * En GET : la recherche ne modifie rien.
     */
    #[Route('/decouvrir', name: 'profil_decouvrir', methods:['GET'])]
    public function decouvrir(Request $request, ProfilRepository $rep, CoeurRepository $coeurRepo): Response{
        $moi = $this->profilCourant($request, $rep);
        if (!$moi){
            return $this->redirectToRoute('demo_connexion');
        }
        $ville = trim($request->query->get('ville', ''));
        $ageMin = trim($request->query->get('ageMin',''));
        // Si la valeur n'est pas un nombre entier, on l'ignore (null = pas de filtre)
        $ageMin = ctype_digit($ageMin) ? (int) $ageMin : null;
        $ageMax =trim($request->query->get('ageMax', ''));
        $ageMax = ctype_digit($ageMax) ? (int) $ageMax : null;
        $erreurs = [];
        if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax){
            $erreurs[] = 'L\'âge minimum doit être inférieur ou égal à l\'âge maximum.';
        }
        
        // À ne pas proposer : soi-même et les profils ayant déjà reçu notre cœur.
        // La liste contient toujours au moins notre id, donc NOT IN n'est jamais vide.
        $exclus = [$moi->getId()];
        foreach ($coeurRepo->findBy(['emetteur' => $moi]) as $coeur) {
            $exclus[] = $coeur->getDestinataire()->getId();
        }

        $profils = [];
        // La requête n'est lancée que si les critères sont valides
        if ($erreurs == null){
            $profils = $rep->decouvrir($exclus, $ville, $ageMin, $ageMax);
        }
        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profils,
            'ville'   => $ville,
            'ageMin'  => $ageMin,
            'ageMax'  => $ageMax,
            'erreurs' => $erreurs,
        ]);
    }
}
