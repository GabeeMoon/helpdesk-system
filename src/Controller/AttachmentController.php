<?php

namespace App\Controller;

use App\Entity\Attachment;
use App\Security\Voter\TicketVoter;
use App\Service\FileUploader;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class AttachmentController extends AbstractController
{
    #[Route('/attachments/{id}', name: 'app_attachment_download', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function download(Attachment $attachment, FileUploader $fileUploader): Response
    {
        $ticket = $attachment->getMessage()->getTicket();
        $this->denyAccessUnlessGranted(TicketVoter::VIEW, $ticket);

        if ($attachment->getMessage()->isInternal() && !$this->isGranted(TicketVoter::INTERNAL_NOTE, $ticket)) {
            throw $this->createAccessDeniedException('Você não tem permissão para acessar este anexo.');
        }

        $path = $fileUploader->getAttachmentPath($attachment->getStoredName());
        if (!is_file($path)) {
            throw $this->createNotFoundException('Arquivo não encontrado.');
        }

        $response = new BinaryFileResponse($path);
        $disposition = $attachment->isImage()
            ? ResponseHeaderBag::DISPOSITION_INLINE
            : ResponseHeaderBag::DISPOSITION_ATTACHMENT;

        $response->setContentDisposition($disposition, $attachment->getOriginalName());
        $response->headers->set('Content-Type', $attachment->getMimeType());
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
