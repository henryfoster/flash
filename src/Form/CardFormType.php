<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Card;
use App\Entity\Deck;
use App\Repository\DeckRepository;
use App\Service\Factory\CardFactory;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Card>
 */
class CardFormType extends AbstractType
{
    public function __construct(private readonly Security $security)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('frontContent', MarkdownEditorType::class, [
                'label' => 'FRONT',
                'label_attr' => [
                    'class' => '',
                ],
                'empty_data' => '',
            ])
            ->add('backContent', MarkdownEditorType::class, [
                'label' => 'BACK',
                'label_attr' => [
                    'class' => '',
                ],
                'empty_data' => '',
            ])
            ->add('hint', MarkdownEditorType::class, [
                'required' => false,
                'label' => 'HINT',
                'attr' => [
                    'rows' => 1,
                ],
                'label_attr' => [
                    'class' => '',
                ],
            ])
            ->add('example', MarkdownEditorType::class, [
                'required' => false,
                'label' => 'EXAMPLE/EXPLANATION',
                'attr' => [
                    'rows' => 1,
                ],
                'label_attr' => [
                    'class' => '',
                ],
            ])
            ->add('reference', TextType::class, [
                'label' => 'reference url',
                'required' => false,
            ])
            ->add('deck', EntityType::class, [
                'class' => Deck::class,
                'label' => 'deck',
                'required' => true,
                'choice_label' => 'name',
                'query_builder' => function (DeckRepository $deckRepository) {
                    return $deckRepository->createQueryBuilder('d')
                        ->where('d.owner = :owner')
                        ->setParameter('owner', $this->security->getUser())
                        ->orderBy('d.name', 'ASC')
                    ;
                },
                'data' => $options['deck'] ?? null,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'empty_data' => function (FormInterface $form) {
                return CardFactory::create(
                    $form->get('frontContent')->getData(),
                    $form->get('backContent')->getData(),
                    $form->get('deck')->getData(),
                );
            },
            'data_class' => Card::class,
            'deck' => null,
        ]);
    }
}
