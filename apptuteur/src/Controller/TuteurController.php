<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Service\TuteurProvider;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController {
    #[Route('/tuteurs', name:'tuteur_index', methods: ['GET'])]
    public function index(TuteurProvider $provider): Response{
        return $this->render('tuteur/index.html.twig', ['tuteurs' => $provider->findAll(), ]);
    }
}