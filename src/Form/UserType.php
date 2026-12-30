<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('identifier')
            ->add('role', EnumType::class, [
                'class' => UserRole::class,
                'choice_label' => fn (UserRole $role) => $role->label(),
                // Disabled fields ignore submitted data, so the role cannot be changed at all.
                'disabled' => $options['lock_role'],
                'help' => true === $options['lock_role'] ? 'You cannot change your own role.' : null,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'lock_role' => false,
        ]);
        $resolver->setAllowedTypes('lock_role', 'bool');
    }
}
