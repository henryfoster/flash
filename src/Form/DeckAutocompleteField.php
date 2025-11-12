<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Deck;
use App\Entity\User;
use App\Repository\DeckRepository;
use App\Service\Learning\LearningAlgorithm\SM2Algorithm;
use DateTime;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\Autocomplete\Form\AsEntityAutocompleteField;
use Symfony\UX\Autocomplete\Form\BaseEntityAutocompleteType;

/**
 * @extends AbstractType<array<int, Deck>>
 */
#[AsEntityAutocompleteField]
class DeckAutocompleteField extends AbstractType
{
    public function __construct(
        private readonly Security $security,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $referer = $this->requestStack->getMainRequest()?->headers->get('referer');

        $resolver->setDefaults([
            'class' => Deck::class,
            'placeholder' => 'Choose a Deck',
            'choice_label' => 'name',
            'multiple' => true,
            'attr' => [
                'data-controller' => 'custom-autocomplete',
            ],
            'required' => false,
            'query_builder' => function (DeckRepository $repository) use ($referer) {
                /** @var User $user */
                $user = $this->security->getUser();
                $qb = $repository->createBaseQueryWithCards();
                $qb = $repository->addOwnerFilter($user, $qb);
                $qb = $repository->addArchivedFilter(false, $qb);

                if ($referer && str_contains($referer, SM2Algorithm::MODE)) {
                    $qb = $repository->addSm2AvailableCardsFilter($qb);
                    $qb->setParameter('today', new DateTime()->setTime(0, 0, 0));
                }

                return $qb;
            },
        ]);
    }

    public function getParent(): string
    {
        return BaseEntityAutocompleteType::class;
    }
}
