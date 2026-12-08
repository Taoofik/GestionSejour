<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_INFIRMIER')]
final class InfirmierController extends AbstractController
{
    #[Route('/infirmier', name: 'infirmier_index')]
    public function index(): Response
    {
        return $this->render('infirmier/index.html.twig');
    }
}
