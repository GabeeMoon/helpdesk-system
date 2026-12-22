<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class ResetPasswordChangeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('plainPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'mapped' => false,
            'first_options' => [
                'label' => 'Nova senha',
                'attr' => ['autocomplete' => 'new-password', 'placeholder' => 'Mínimo de 8 caracteres'],
            ],
            'second_options' => [
                'label' => 'Confirmar nova senha',
                'attr' => ['autocomplete' => 'new-password', 'placeholder' => 'Repita a nova senha'],
            ],
            'invalid_message' => 'As senhas informadas não conferem.',
            'constraints' => [
                new NotBlank(message: 'Informe uma nova senha.'),
                new Length(min: 8, max: 4096, minMessage: 'A senha deve ter pelo menos {{ limit }} caracteres.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([]);
    }
}
