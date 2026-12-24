<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Category;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('picture', FileType::class, [
                'label' => 'Picture',
                'help' => 'PNG, JPEG or WebP, up to 5 MB. The site finds its colours for you.',
                'mapped' => false,
                'required' => !$options['data']?->picture,
                'attr' => ['accept' => 'image/png,image/jpeg,image/webp'],
                'constraints' => [
                    new Assert\Image(
                        maxSize: '5M',
                        mimeTypes: ['image/png', 'image/jpeg', 'image/webp'],
                        maxWidth: 6000,
                        maxHeight: 6000,
                        mimeTypesMessage: 'Choose a PNG, JPEG or WebP picture.',
                    ),
                    ...$options['data']?->picture ? [] : [new Assert\NotNull(message: 'Choose a picture.')],
                ],
            ])
            ->add('name', TextType::class, ['empty_data' => ''])
            ->add('description', TextareaType::class, ['empty_data' => '', 'attr' => ['rows' => 4]])
            ->add('priceInCents', MoneyType::class, ['label' => 'Price', 'currency' => 'USD', 'divisor' => 100, 'html5' => true, 'attr' => ['min' => 0, 'step' => '0.01']])
            ->add('category', EntityType::class, ['class' => Category::class, 'choice_label' => 'name', 'placeholder' => 'Choose one']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Product::class]);
    }
}
