<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/categories')]
class CategoryAdminController extends AbstractController
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', name: 'app_admin_categories_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/categories/index.html.twig', [
            'categories' => $this->categoryRepository->findAllOrdered(),
        ]);
    }

    #[Route('/new', name: 'app_admin_categories_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($category);
            $this->em->flush();
            $this->addFlash('success', 'Categoria criada com sucesso!');

            return $this->redirectToRoute('app_admin_categories_index');
        }

        return $this->render('admin/categories/form.html.twig', [
            'form' => $form,
            'isNew' => true,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_categories_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Category $category, Request $request): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Categoria atualizada!');

            return $this->redirectToRoute('app_admin_categories_index');
        }

        return $this->render('admin/categories/form.html.twig', [
            'form' => $form,
            'isNew' => false,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_categories_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Category $category, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('category_delete_' . $category->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF inválido.');
        }

        $this->em->remove($category);
        $this->em->flush();
        $this->addFlash('success', 'Categoria excluída.');

        return $this->redirectToRoute('app_admin_categories_index');
    }
}
