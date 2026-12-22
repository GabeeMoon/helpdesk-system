<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Department;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nome da categoria',
                'attr' => ['placeholder' => 'Ex: Hardware, Rede, Financeiro...'],
            ])
            ->add('department', EntityType::class, [
                'class' => Department::class,
                'label' => 'Departamento padrão',
                'placeholder' => 'Nenhum',
                'required' => false,
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Ativa',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
        ]);
    }
}
