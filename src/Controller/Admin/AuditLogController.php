<?php

namespace App\Controller\Admin;

use App\Repository\AuditLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/audit')]
class AuditLogController extends AbstractController
{
    #[Route('', name: 'app_admin_audit_index', methods: ['GET'])]
    public function index(Request $request, AuditLogRepository $auditLogRepository): Response
    {
        $action = $request->query->get('action');
        $entityType = $request->query->get('entity');
        $page = max(1, $request->query->getInt('page', 1));

        $result = $auditLogRepository->search(
            is_string($action) ? $action : null,
            is_string($entityType) ? $entityType : null,
            $page,
            25
        );

        return $this->render('admin/audit/index.html.twig', [
            'logs' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'actions' => $auditLogRepository->findDistinctActions(),
            'selectedAction' => is_string($action) ? $action : '',
            'selectedEntity' => is_string($entityType) ? $entityType : '',
        ]);
    }
}
