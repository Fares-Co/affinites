<?php
namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Gère les cœurs : envoyer, voir ses cœurs et ses matchs, retirer.
 */
class CoeurController extends AbstractController{

    /**
     * Envoie un cœur du profil courant au profil {id}.
     * En POST, car cette action modifie la base. Se termine toujours par une
     * redirection, pour qu'un F5 ne renvoie pas le formulaire.
     */
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods:['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response{
        // Le jeton prouve que la demande vient bien de notre formulaire
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $moi = $this->profilCourant($request, $repo);
        if (!$moi){
            $this->addFlash('success', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }
        // Le profil visé doit exister et être actif, sinon erreur 404
        $cible = $repo->find($id);
        if (!$cible||!$cible->isActif() ) {
            throw $this->createNotFoundException('Profil introuvable');
        }
        // On ne peut pas s'envoyer un cœur à soi-même
        if ($moi->getId() === $cible->getId()){
            $this->addFlash('success', 'Vous ne pouvez pas vous envoyer un cœur.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }
        // Un seul cœur par destinataire (la contrainte unique le garantit aussi en base)
        $dejaEnvoye = $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible]);
        if ($dejaEnvoye) {
            $this->addFlash('success', 'Vous avez déjà envoyé un cœur à ce profil.' );
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }
            // La date d'envoi est remplie par le constructeur de Coeur
            $coeur = new Coeur();
            $coeur->setEmetteur($moi);
            $coeur->setDestinataire($cible);
            $em->persist($coeur);
            $em->flush();
        // Il y a match si l'autre profil nous avait déjà envoyé un cœur
        $inverse = $coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi]);
        if ($inverse) {
            $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Cœur envoyé.');
        }
        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    /**
     * Retourne le profil choisi dans la session, ou null s'il n'y en a pas
     * (ou s'il n'est plus actif). La session ne garde que l'id : on relit
     * donc le profil en base pour avoir des données à jour.
     */
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil{
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;
        return ($profil && $profil->isActif()) ? $profil : null;
    }

    /**
     * Affiche les matchs, les cœurs envoyés et les cœurs reçus du profil courant.
     */
    #[Route('/mes-coeurs', name:'coeur_mes_coeurs', methods:['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response {
        $moi = $this->profilCourant($request, $repo);
        if (!$moi){
            $this->addFlash('success', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }
        // Du plus récent au plus ancien
        $envoyes =  $coeurRepo->findBy(['emetteur' => $moi], ['dateEnvoi' => 'DESC']);
        $recus =  $coeurRepo->findBy(['destinataire' => $moi], ['dateEnvoi' => 'DESC']);
        $matchs = $coeurRepo->findMatchs($moi);

        return $this->render('coeur/mes_coeurs.html.twig', [
            'matchs' => $matchs,
            'envoyes' => $envoyes,
            'recus' => $recus,
        ]);
    }

    /**
     * Supprime un cœur envoyé. Ici {id} est l'id du cœur, pas celui d'un profil.
     */
    #[Route('/coeurs/{id<\d+>}/retirer', name:'coeur_retirer', methods:['POST'])]
    public function retirer(Request $request, int $id, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $em ): Response {
        $moi = $this->profilCourant($request, $repo);
        if (!$moi){
            $this->addFlash('success', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }
        if (!$this->isCsrfTokenValid( 'coeur_retirer_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $coeur = $coeurRepo->find($id);
        if (!$coeur){
            throw $this->createNotFoundException('Coeur Introuvable');
        }
        // Seul l'émetteur peut retirer son cœur, sinon erreur 403
        if ($moi->getId() !== $coeur->getEmetteur()->getId()){
            throw $this->createAccessDeniedException('Ce cœur n\'est pas à vous.');
        }
        $em->remove($coeur);
        $em->flush();

        $this->addFlash('success', 'Cœur retiré.');
        return $this->redirectToRoute('coeur_mes_coeurs');
    }
}