<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use App\Service\FileUploader;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class TicketType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('subject', TextType::class, [
                'label' => 'Assunto',
                'attr' => ['placeholder' => 'Resumo objetivo da solicitação'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Descrição detalhada',
                'attr' => ['rows' => 5, 'placeholder' => 'Descreva o problema, passos para reproduzir ou impacto...'],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'label' => 'Categoria',
                'placeholder' => 'Selecione uma categoria',
                'required' => false,
                'query_builder' => static fn (CategoryRepository $r) => $r->createQueryBuilder('c')->where('c.isActive = true')->orderBy('c.name', 'ASC'),
            ])
            ->add('priority', EnumType::class, [
                'class' => TicketPriority::class,
                'label' => 'Prioridade / SLA',
                'choice_label' => static fn (TicketPriority $p): string => sprintf('%s (%dh)', $p->label(), $p->slaHours()),
            ])
            ->add('assignee', EntityType::class, [
                'class' => User::class,
                'label' => 'Responsável',
                'placeholder' => 'Atribuição automática / Sem responsável',
                'required' => false,
                'query_builder' => static fn (UserRepository $r) => $r->createQueryBuilder('u')
                    ->where('u.isActive = true')
                    ->andWhere("u.role IN ('ROOT', 'ADMIN', 'AGENT')")
                    ->orderBy('u.name', 'ASC'),
            ])
            ->add('coparticipants', EntityType::class, [
                'class' => User::class,
                'label' => 'Coparticipantes',
                'multiple' => true,
                'required' => false,
                'choice_label' => static fn (User $u): string => sprintf('%s (%s)', $u->getName(), $u->getEmail()),
                'query_builder' => static fn (UserRepository $r) => $r->createQueryBuilder('u')->where('u.isActive = true')->orderBy('u.name', 'ASC'),
            ])
            ->add('attachment', FileType::class, [
                'label' => 'Anexo inicial (opcional)',
                'mapped' => false,
                'required' => false,
                'help' => 'Máx. 10 MB. Formatos: JPG, PNG, GIF, WebP, PDF, TXT, CSV, DOC(X), XLS(X), ZIP, MP3.',
                'constraints' => [
                    new File(
                        maxSize: '10M',
                        mimeTypes: FileUploader::ALLOWED_ATTACHMENT_MIMES,
                        mimeTypesMessage: 'Formato de arquivo não permitido.',
                        maxSizeMessage: 'O anexo deve ter no máximo 10 MB.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Ticket::class,
        ]);
    }
}
