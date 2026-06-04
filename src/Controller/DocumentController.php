<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Document;
use App\Repository\DocumentRepository;
use App\Service\DocumentManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DocumentController extends AbstractController
{
    #[Route('/documents', name: 'document_index', methods: ['GET'])]
    public function index(DocumentRepository $documentRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            return new Response('Unauthorized or invalid user type', 401);
        }

        $documents = $documentRepository->findAccessibleByUser($user);

        $html = '<h1>Your Accessible Documents</h1><ul>';
        foreach ($documents as $doc) {
            $html .= sprintf('<li><a href="/documents/%d">%s</a> (Owner: %s)</li>', $doc->getId(), htmlspecialchars($doc->getTitle()), htmlspecialchars($doc->getOwner()->getEmail()));
        }
        $html .= '</ul>';

        return new Response($html);
    }

    #[Route('/documents/{id}', name: 'document_view', methods: ['GET'])]
    #[IsGranted('DOCUMENT_VIEW', subject: 'document')]
    public function view(Document $document, DocumentManagerInterface $documentManager, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            return new Response('Unauthorized or invalid user type', 401);
        }

        // In a real app, this private key comes from a secure session vault or client-side decrypt
        // For demonstration, we'll try to get it from a header or session.
        $userPrivateKey = $request->getSession()->get('user_private_key');

        if (!$userPrivateKey) {
             return new Response('Private key not found in session. In a SOC 2 app, you would be prompted to provide it.', 401);
        }

        try {
            // The manager handles all the Envelope Decryption math
            $plainText = $documentManager->readDocumentContent($document, $user, $userPrivateKey);

            return new Response(sprintf('<h1>%s</h1><div>%s</div>', htmlspecialchars($document->getTitle()), nl2br(htmlspecialchars($plainText))));
        } catch (\Exception $e) {
            return new Response('Error decrypting document: ' . $e->getMessage(), 500);
        }
    }
}
