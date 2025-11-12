<?php

declare(strict_types=1);

namespace App\Form;

use App\Model\CardSearchFilter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<CardSearchFilter>
 */
class CardSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('searchString', TextType::class, [
                'label' => 'search',
                'attr' => [
                    'class' => 'p-2.5',
                    'placeholder' => 'Search cards...',
                ],
                'required' => false,
            ])
            ->add('starred', ChoiceType::class, [
                'label' => 'starred',
                'required' => false,
                'choices' => [
                    'starred' => true,
                    'not starred' => false,
                ],
                'placeholder' => 'all',
            ])
            ->add('archived', ChoiceType::class, [
                'label' => 'archived',
                'required' => false,
                'choices' => [
                    'archived' => true,
                    'not archived' => false,
                ],
                'placeholder' => 'all',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CardSearchFilter::class,
        ]);
    }
}
