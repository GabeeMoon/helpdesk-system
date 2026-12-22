<?php

namespace App\Controller\Admin;

use App\Entity\Department;
use App\Form\DepartmentType;
use App\Repository\DepartmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/departments')]
class DepartmentAdminController extends AbstractController
{
    public function __construct(
        private readonly DepartmentRepository $departmentRepository,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', name: 'app_admin_departments_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/departments/index.html.twig', [
            'departments' => $this->departmentRepository->findAllOrdered(),
        ]);
    }

    #[Route('/new', name: 'app_admin_departments_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $department = new Department();
        $form = $this->createForm(DepartmentType::class, $department);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($department);
            $this->em->flush();
            $this->addFlash('success', 'Departamento criado com sucesso!');

            return $this->redirectToRoute('app_admin_departments_index');
        }

        return $this->render('admin/departments/form.html.twig', [
            'form' => $form,
            'isNew' => true,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_departments_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Department $department, Request $request): Response
    {
        $form = $this->createForm(DepartmentType::class, $department);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Departamento atualizado!');

            return $this->redirectToRoute('app_admin_departments_index');
        }

        return $this->render('admin/departments/form.html.twig', [
            'form' => $form,
            'isNew' => false,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_departments_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Department $department, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('department_delete_' . $department->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $this->em->remove($department);
        $this->em->flush();
        $this->addFlash('success', 'Departamento excluído.');

        return $this->redirectToRoute('app_admin_departments_index');
    }
}
