<?php
namespace App\Controller;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page de statistiques du site. Lecture seule, accessible sans profil.
 */
class StatistiqueController extends AbstractController{
    /**
     * Affiche les totaux, le nombre de profils par ville et les profils les plus aimés.
     */
    #[Route('/statistiques', name:'stats_index', methods:['GET'])]
    public function statistiques(ProfilRepository $profilRepo, CoeurRepository $coeurRepo):Response{
        $actifs = $profilRepo->count(['actif' => true]);
        // Sans critère, count() compte toutes les lignes de la table
        $coeurs = $coeurRepo->count();
        $villes = $profilRepo->compterParVille();
        $plusAimes = $coeurRepo->lesPlusAimes();
        return $this->render('statistique/index.html.twig', ['actifs'=>$actifs, 'coeurs'=>$coeurs, 'villes'=>$villes, 'plusAimes' =>$plusAimes]);
    }
}