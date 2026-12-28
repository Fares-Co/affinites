<?php
namespace App\Controller;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StatistiqueController extends AbstractController{
    #[Route('/statistiques', name:'stats_index', methods:['GET'])]
    public function statistiques(ProfilRepository $profilRepo, CoeurRepository $coeurRepo):Response{
        $actifs = $profilRepo->count(['actif' => true]);
        $coeurs = $coeurRepo->count();
        $villes = $profilRepo->compterParVille();
        $plusAimes = $coeurRepo->lesPlusAimes();
        return $this->render('statistique/index.html.twig', ['actifs'=>$actifs, 'coeurs'=>$coeurs, 'villes'=>$villes, 'plusAimes' =>$plusAimes]);
    }
}