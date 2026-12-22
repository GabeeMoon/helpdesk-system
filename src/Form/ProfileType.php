<?php

namespace App\Form;

use App\Entity\Department;
use App\Entity\User;
use App\Service\FileUploader;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome completo',
            ])
            ->add('email', EmailType::class, [
                'label' => 'E-mail',
            ])
            ->add('department', EntityType::class, [
                'class' => Department::class,
                'label' => 'Departamento',
                'placeholder' => 'Nenhum departamento',
                'required' => false,
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Foto de perfil',
                'mapped' => false,
                'required' => false,
                'help' => 'JPG, PNG, GIF ou WebP. Máximo de 2 MB.',
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: FileUploader::ALLOWED_AVATAR_MIMES,
                        mimeTypesMessage: 'Envie apenas imagens (JPG, PNG, GIF ou WebP).',
                        maxSizeMessage: 'A imagem deve ter no máximo 2 MB.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
