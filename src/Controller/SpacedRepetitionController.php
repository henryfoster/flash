<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Deck;
use App\Entity\User;
use App\Form\SelectDecksType;
use App\Model\CardFilter;
use App\Model\Dto\CardRatingDto;
use App\Service\Learning\CardSession\SessionStatistics;
use App\Service\Learning\LearningAlgorithm\SM2Algorithm;
use App\Service\Learning\LearningAlgorithm\SpacedRepetitionAlgorithmProvider;
use App\Service\Learning\SessionRepository\SessionRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class SpacedRepetitionController extends AbstractController
{
    #[Route('/learn', 'app_learn_index')]
    public function selectDecks(
        Request $request,
        SpacedRepetitionAlgorithmProvider $spacedRepetitionAlgorithmProvider,
        SessionRepositoryInterface $sessionRepository,
        SessionStatistics $sessionStatistics,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^(?:sm2_mode|power_learning_mode)$/'])]
        string $algorithm = SM2Algorithm::MODE,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_INT)]
        int $cardCount = 15,
    ): Response {

        /** @var User $loggedInUser */
        $loggedInUser = $this->getUser();
        $cardFilter = new CardFilter($loggedInUser);
        $cardFilter->setCardCount($cardCount);
        $form = $this->createForm(SelectDecksType::class, $cardFilter);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /* @var Deck $deck */
            $spacedRepetitionAlgorithmProvider->getAlgorithm($algorithm)->initiateLearningCards(
                $cardFilter
            );

            return $this->redirectToRoute('app_learn_next', ['algorithm' => $algorithm]);
        }

        $totalCardCount = $sessionStatistics->getTotalCardCount();
        $remainingCards = $sessionStatistics->getRemainingCardCount();

        $sessionRepository->clear();

        return $this->render('learningSession/learningIndex.html.twig', [
            'form' => $form,
            'algorithm' => $algorithm,
            'cardCount' => $totalCardCount,
            'remainingCards' => $remainingCards,
        ]);
    }

    #[Route('/learn/{algorithm}/next', 'app_learn_next')]
    public function nextCard(
        string $algorithm,
        SpacedRepetitionAlgorithmProvider $algorithmProvider,
        SessionStatistics $sessionStatistics,
    ): Response {
        $card = $algorithmProvider->getAlgorithm($algorithm)->getNextCard();
        if (null === $card) {
            $this->addFlash('success', 'Training finished!');

            return $this->redirectToRoute('app_learn_index', ['algorithm' => $algorithm]);
        }

        return $this->render('learningSession/cardShow.html.twig', [
            'card' => $card,
            'remaining' => $sessionStatistics->getRemainingCardCount(),
            'startCount' => $sessionStatistics->getTotalCardCount(),
            'algorithm' => $algorithm,
        ]);
    }

    #[Route('/learn/{algorithm}/rate-card', name: 'app_learn_rate', methods: ['POST'])]
    public function rateCard(
        string $algorithm,
        Request $request,
        SpacedRepetitionAlgorithmProvider $algorithmProvider,
        ValidatorInterface $validator,
    ): Response {
        $rating = $request->getPayload()->get('rating');
        if (!is_numeric($rating)) {
            $this->addFlash('error', 'Rating must be a number');

            return $this->redirectToRoute('app_learn_next', ['algorithm' => $algorithm]);
        }
        $dto = new CardRatingDto((int) $rating);

        $errors = $validator->validate($dto);
        if ($errors->count() > 0) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error->getMessage());
            }

            return $this->redirectToRoute('app_learn_next', ['algorithm' => $algorithm]);
        }

        $algorithmProvider->getAlgorithm($algorithm)->rateCard($dto->rating);

        return $this->redirectToRoute('app_learn_next', ['algorithm' => $algorithm]);
    }
}
