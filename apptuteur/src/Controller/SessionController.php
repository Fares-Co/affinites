<?php
namespace App\Controller;

use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Connexion simplifiée pour la démonstration : on choisit un profil dans une
 * liste, sans mot de passe. Le choix est gardé dans la session.
 */
class SessionController extends AbstractController{

    /**
     * Affiche la liste des profils actifs, triés par pseudo.
     */
    #[Route('/demo/connexion', name:'demo_connexion', methods:['GET'])]
    public function connexion(ProfilRepository $repo):Response{
        return $this->render('demo/connexion.html.twig', ['profils' => $repo->findBy(['actif'=>true], ['pseudo'=> 'ASC'])]);
    }

    /**
     * Enregistre dans la session le profil {id} choisi.
     */
    #[Route('/demo/connexion/{id<\d+>}', name:'demo_choisir', methods:['POST'])]
    public function choisir(int $id, Request $request, ProfilRepository $repo): Response
        {
        // Le jeton prouve que la demande vient bien de notre formulaire
        if (!$this->isCsrfTokenValid('demo_choisir', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $profil = $repo->find($id);
        if (!$profil || !$profil->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $session = $request->getSession();
        // L'id sert à retrouver le profil, le pseudo sert à l'afficher dans le menu
        $session->set('profil_id', $profil->getId());
        $session->set('profil_pseudo', $profil->getPseudo());

        $this->addFlash('success', 'Vous naviguez en tant que ' . $profil->getPseudo() . '.');

        return $this->redirectToRoute('profil_index');
    }

    /**
     * Oublie le profil choisi et revient à la liste.
     */
    #[Route('/demo/deconnexion', name:'demo_deconnexion', methods:['POST'])]
    public function deconnexion(Request $request):Response {
        if (!$this->isCsrfTokenValid('demo_deconnexion',  $request->request->get('_token') )){
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $session = $request->getSession();
        $session->remove('profil_id');
        $session->remove('profil_pseudo');
        return $this->redirectToRoute('demo_connexion');
    }
}