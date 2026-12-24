<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['empty_data' => '', 'attr' => ['autocomplete' => 'name']])
            ->add('email', EmailType::class, ['empty_data' => '', 'attr' => ['autocomplete' => 'email']])
            ->add('newPassword', PasswordType::class, [
                'help' => 'Leave it empty to keep the current one.',
                'mapped' => false,
                'required' => false,
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => new Assert\Length(min: 8, max: 200, minMessage: 'Use at least 8 characters.'),
            ])
            ->add('currentPassword', PasswordType::class, [
                'help' => 'Needed for any change.',
                'mapped' => false,
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => new UserPassword(message: 'This is not your current password.'),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => User::class]);
    }
}
