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

class CoeurController extends AbstractController{

    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods:['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response{
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $moi = $this->profilCourant($request, $repo);
        if (!$moi){
            $this->addFlash('success', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }
        $cible = $repo->find($id);
        if (!$cible||!$cible->isActif() ) {
            throw $this->createNotFoundException('Profil introuvable');
        }
        if ($moi->getId() === $cible->getId()){
            $this->addFlash('success', 'Vous ne pouvez pas vous envoyer un cœur.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }
        $dejaEnvoye = $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible]);
        if ($dejaEnvoye) {
            $this->addFlash('success', 'Vous avez déjà envoyé un cœur à ce profil.' );
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }
            $coeur = new Coeur();
            $coeur->setEmetteur($moi);
            $coeur->setDestinataire($cible);
            $em->persist($coeur);
            $em->flush();
        $inverse = $coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi]);
        if ($inverse) {
            $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Cœur envoyé.');
        }
        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil{
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;
        return ($profil && $profil->isActif()) ? $profil : null;
    }

    #[Route('/mes-coeurs', name:'coeur_mes_coeurs', methods:['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response {
        $moi = $this->profilCourant($request, $repo);
        if (!$moi){
            $this->addFlash('success', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }
        $envoyes =  $coeurRepo->findBy(['emetteur' => $moi], ['dateEnvoi' => 'DESC']);
        $recus =  $coeurRepo->findBy(['destinataire' => $moi], ['dateEnvoi' => 'DESC']);
        $matchs = $coeurRepo->findMatchs($moi);

        return $this->render('coeur/mes_coeurs.html.twig', [
            'matchs' => $matchs,
            'envoyes' => $envoyes,
            'recus' => $recus,
        ]);
    }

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
        if ($moi->getId() !== $coeur->getEmetteur()->getId()){
            throw $this->createAccessDeniedException('Ce cœur n\'est pas à vous.');
        }
        $em->remove($coeur);
        $em->flush();

        $this->addFlash('success', 'Cœur retiré.');
        return $this->redirectToRoute('coeur_mes_coeurs');
    }
}