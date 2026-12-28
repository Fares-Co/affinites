<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Service\TuteurProvider;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page des tuteurs (TP précédent).
 */
class TuteurController extends AbstractController {
    /**
     * Affiche la liste fournie par le service TuteurProvider.
     */
    #[Route('/tuteurs', name:'tuteur_index', methods: ['GET'])]
    public function index(TuteurProvider $provider): Response{
        return $this->render('tuteur/index.html.twig', ['tuteurs' => $provider->findAll(), ]);
    }
}