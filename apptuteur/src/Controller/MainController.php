<?php
// src/Controller/MainController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MainController extends AbstractController
{
    // Première page du TP : une réponse HTML écrite directement
    #[Route('/index', methods: ['GET'])]
    public function index(): Response
    {
        return new Response('<html><body>Votre première page</body></html>');
    }

    // Partie 1 (Q.4 a 7) : recuperation du parametre via la query string
    // Equivaut en PHP "classique" a : $_GET['nom'] ?? 'Inconnu'
    #[Route('/bonjour_query', name: 'bonjour_query', methods: ['GET'])]
    public function indexbisQuery(): Response
    {
        $request = Request::createFromGlobals();
        $nom = $request->query->get('nom', 'Inconnu');

        return new Response('<html><body>Bonjour ' . htmlspecialchars($nom) . '</body></html>');
    }

    // Partie 2 : parametre de route, valeur par defaut + contrainte + methode GET
    #[Route(
        '/bonjour/{nom}',
        name: 'bonjour',
        defaults: ['nom' => 'Inconnu'],
        requirements: ['nom' => '[A-Za-z]+'],
        methods: ['GET']
    )]
    public function indexbis(string $nom): Response
    {
        return $this->render('main/bonjour.html.twig', ['nom' => $nom]);
    }

    // Partie 2 Q.10 : plus d'attribut de route, la route est declaree dans config/routes.yaml
    public function indexter(int $nbr): Response
    {
        return new Response("<html><body>$nbr</body></html>");
    }
}
