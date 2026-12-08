<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\UtilisateurType;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/utilisateurs')]
final class AdminUtilisateurController extends AbstractController
{
    #[Route('', name: 'admin_utilisateur_index', methods: ['GET'])]
    public function index(UtilisateurRepository $repository): Response
    {
        return $this->render('admin/utilisateur/index.html.twig', [
            'utilisateurs' => $repository->findBy([], ['nom' => 'ASC', 'prenom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_utilisateur_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $utilisateur = new Utilisateur();
        $form = $this->createForm(UtilisateurType::class, $utilisateur);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $role = $form->get('role')->getData();

            // Un infirmier est forcément rattaché à un service
            if ($role === 'ROLE_INFIRMIER' && null === $utilisateur->getService()) {
                $form->get('service')->addError(new FormError('Un infirmier doit être rattaché à un service.'));
            }

            if ($form->isValid()) {
                $utilisateur->setRoles([$role]);
                if ($role === 'ROLE_ADMIN') {
                    $utilisateur->setService(null);
                }
                $utilisateur->setPassword($hasher->hashPassword($utilisateur, $form->get('plainPassword')->getData()));

                $em->persist($utilisateur);
                $em->flush();

                $this->addFlash('success', sprintf('Utilisateur %s %s créé.', $utilisateur->getPrenom(), $utilisateur->getNom()));

                return $this->redirectToRoute('admin_utilisateur_index');
            }
        }

        return $this->render('admin/utilisateur/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/supprimer', name: 'admin_utilisateur_delete', methods: ['POST'])]
    public function delete(Utilisateur $utilisateur, Request $request, EntityManagerInterface $em): Response
    {
        if ($utilisateur->getUserIdentifier() === $this->getUser()?->getUserIdentifier()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
        } elseif ($this->isCsrfTokenValid('delete'.$utilisateur->getId(), $request->getPayload()->getString('_token'))) {
            $em->remove($utilisateur);
            $em->flush();
            $this->addFlash('success', 'Utilisateur supprimé.');
        }

        return $this->redirectToRoute('admin_utilisateur_index');
    }
}
