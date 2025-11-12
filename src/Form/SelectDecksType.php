<?php

declare(strict_types=1);

namespace App\Form;

use App\Model\CardFilter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<CardFilter>
 */
class SelectDecksType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('decks', DeckAutocompleteField::class, [
                'label' => 'Select Decks',
                'attr' => ['class' => ''],
                'placeholder' => 'Choose a Deck',
                'extra_options' => [
                    'form_data' => $builder->getData()?->getDecks(),
                ],
            ])
            ->add('cardCount', ChoiceType::class, [
                'label' => 'cards',
                'choices' => [
                    5 => 5,
                    10 => 10,
                    15 => 15,
                    20 => 20,
                    25 => 25,
                    30 => 30,
                    50 => 50,
                ],
            ])
            ->add('star', CheckboxType::class, [
                'label' => ' Only Favourites⭐️',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CardFilter::class,
        ]);
    }
}
