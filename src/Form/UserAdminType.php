<?php

namespace App\Form;

use App\Entity\Department;
use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class UserAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var bool $isNew */
        $isNew = $options['is_new'];
        /** @var bool $actorIsRoot */
        $actorIsRoot = $options['actor_is_root'];
        /** @var bool $canChangeRole */
        $canChangeRole = $options['can_change_role'];
        /** @var bool $canToggleActive */
        $canToggleActive = $options['can_toggle_active'];

        $allowedRoles = $actorIsRoot
            ? UserRole::cases()
            : [UserRole::USER, UserRole::AGENT];

        $builder
            ->add('name', TextType::class, ['label' => 'Nome completo'])
            ->add('email', EmailType::class, ['label' => 'E-mail'])
            ->add('department', EntityType::class, [
                'class' => Department::class,
                'label' => 'Departamento',
                'placeholder' => 'Nenhum',
                'required' => false,
            ]);

        if ($canChangeRole) {
            $builder->add('role', EnumType::class, [
                'class' => UserRole::class,
                'label' => 'Perfil de acesso',
                'choices' => $allowedRoles,
                'choice_label' => static fn (UserRole $r): string => $r->label(),
            ]);
        }

        if ($canToggleActive) {
            $builder->add('isActive', CheckboxType::class, [
                'label' => 'Conta ativa',
                'required' => false,
            ]);
        }

        $passwordConstraints = [new Length(min: 8, max: 4096, minMessage: 'A senha deve ter pelo menos {{ limit }} caracteres.')];
        if ($isNew) {
            array_unshift($passwordConstraints, new NotBlank(message: 'Informe uma senha inicial.'));
        }

        $builder->add('plainPassword', PasswordType::class, [
            'label' => $isNew ? 'Senha inicial' : 'Nova senha (deixe em branco para manter)',
            'mapped' => false,
            'required' => $isNew,
            'attr' => ['autocomplete' => 'new-password'],
            'constraints' => $passwordConstraints,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'is_new' => false,
            'actor_is_root' => false,
            'can_change_role' => true,
            'can_toggle_active' => true,
        ]);
    }
}
