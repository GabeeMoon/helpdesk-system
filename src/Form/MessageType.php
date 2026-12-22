<?php

namespace App\Form;

use App\Service\FileUploader;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;

class MessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('body', TextareaType::class, [
                'label' => 'Mensagem',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Escreva sua resposta...',
                ],
            ])
            ->add('attachments', FileType::class, [
                'label' => 'Anexos',
                'mapped' => false,
                'multiple' => true,
                'required' => false,
                'constraints' => [
                    new All([
                        new File(
                            maxSize: '10M',
                            mimeTypes: FileUploader::ALLOWED_ATTACHMENT_MIMES,
                            mimeTypesMessage: 'Formato de arquivo não permitido.',
                            maxSizeMessage: 'Cada anexo deve ter no máximo 10 MB.',
                        ),
                    ]),
                ],
            ]);

        if ($options['can_add_internal_note']) {
            $builder->add('isInternal', CheckboxType::class, [
                'label' => 'Nota interna (visível apenas para agentes e administradores)',
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'can_add_internal_note' => false,
        ]);
    }
}
