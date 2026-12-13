<?php

namespace App\Controller\Admin;

use App\Entity\PasskeyCredential;
use App\Entity\User;
use App\Repository\PasskeyCredentialRepository;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class PasskeyController extends AbstractController
{
    #[AdminRoute(path: '/passkeys', name: 'passkeys', options: ['methods' => ['GET']])]
    public function index(PasskeyCredentialRepository $passkeyCredentialRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('admin/passkeys.html.twig', [
            'passkeys' => $passkeyCredentialRepository->findForUser($user),
            'icon' => 'ti ti-key',
            'page_title' => 'Passkeys verwalten',
        ]);
    }

    #[AdminRoute(
        path: '/passkeys/{id}/remove',
        name: 'passkeys_remove',
        options: ['methods' => ['POST'], 'requirements' => ['id' => '\\d+']],
    )]
    public function remove(
        PasskeyCredential $passkey,
        Request $request,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $user = $this->getUser();
        if (!$user instanceof User || $user->getId() !== $passkey->getUser()?->getId()) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('delete-passkey'.$passkey->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $entityManager->remove($passkey);
        $entityManager->flush();
        $this->addFlash('success', 'Passkey wurde entfernt.');

        return $this->redirectToRoute('admin_dashboard_passkeys');
    }
}
