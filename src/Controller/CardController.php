<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Card;
use App\Entity\Deck;
use App\Form\CardFormType;
use App\Repository\CardRepository;
use App\Security\Voter\CardVoter;
use App\Security\Voter\DeckVoter;
use App\Service\Deck\DeckStats;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CardController extends AbstractController
{
    #[Route('/deck/{deck}/cards', name: 'app_card_index')]
    #[Route('/deck/{deck}/card/{card}', name: 'app_card_edit')]
    #[IsGranted(DeckVoter::VIEW, 'deck')]
    public function index(
        Deck $deck,
        Request $request,
        PaginatorInterface $paginator,
        CardRepository $cardRepository,
        DeckStats $deckStats,
        #[Autowire(param: 'app.extended_pagination_limit')]
        int $paginationLimit,
        ?Card $card = null,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_INT)]
        int $page = 1,
    ): Response {
        $form = $this->createForm(CardFormType::class, $card, ['deck' => $deck]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Card $card */
            $card = $form->getData();
            $new = null === $card->getId();
            $cardRepository->save($card);
            if ($new) {
                $this->addFlash('success', 'Card created');
            } else {
                $this->addFlash('success', 'Card updated.');
            }

            return $this->redirectToRoute('app_card_index', ['deck' => $deck->getId()]);
        }

        foreach ($form->getErrors(true) as $error) {
            $this->addFlash('error', $error->getMessage());
        }

        $pagination = $paginator->paginate(
            $cardRepository->getCardsByDeck($deck),
            $page,
            $paginationLimit,
            [
                'defaultSortFieldName' => 'c.createdAt',
                'defaultSortDirection' => 'desc',
            ]
        );

        $deckStatistics = null;
        if ($deck->getId()) {
            $deckStatistics = $deckStats->getDeckStats($deck);
        }

        return $this->render('card/index.html.twig', [
            'pagination' => $pagination,
            'form' => $form,
            'deck' => $deck,
            'card' => $card,
            'deckStatistics' => $deckStatistics,
        ]);
    }

    #[Route('/card/{card}/delete', name: 'app_card_delete', methods: ['POST'])]
    #[IsGranted(CardVoter::EDIT, 'card')]
    public function delete(
        Card $card,
        Request $request,
        CardRepository $cardRepository,
    ): RedirectResponse {
        $deckId = $card->getDeck()->getId();
        $csrfToken = (string) $request->request->get('_token', '');
        if ($this->isCsrfTokenValid('delete'.$card->getId(), $csrfToken)) {
            $cardRepository->remove($card);
            $this->addFlash('success', 'Card removed.');
        } else {
            $this->addFlash('error', 'CSRF token invalid');
        }

        return $this->redirectToRoute('app_card_index', ['deck' => $deckId]);
    }

    #[Route('/card/{card}/star-toggle', name: 'app_card_star_toggle', methods: ['POST'])]
    #[IsGranted(CardVoter::EDIT, 'card')]
    public function cardStarToggle(Card $card, Request $request, CardRepository $cardRepository): RedirectResponse
    {
        $csrfTokenId = 'star'.$card->getId();
        $csrfFromRequest = (string) $request->request->get('_token', '');

        if ($this->isCsrfTokenValid($csrfTokenId, $csrfFromRequest)) {
            $card->setStar(!$card->isStar());
            $cardRepository->save($card);
            $this->addFlash('success', $card->isStar() ? 'starred card '.$card->getId() : 'unstarred card '.$card->getId());
        } else {
            $this->addFlash('error', 'CSRF token invalid');
        }

        $ref = $request->headers->get('referer', '/');

        return $this->redirect($ref);
    }

    #[Route('/card/{card}/archive-toggle', name: 'app_card_archive_toggle', methods: ['POST'])]
    #[IsGranted(CardVoter::EDIT, 'card')]
    public function cardArchiveToggle(Card $card, Request $request, CardRepository $cardRepository): RedirectResponse
    {
        $csrfTokenId = 'archive'.$card->getId();
        $csrfFromRequest = (string) $request->request->get('_token', '');

        if ($this->isCsrfTokenValid($csrfTokenId, $csrfFromRequest)) {
            $card->setArchived(!$card->isArchived());
            $cardRepository->save($card);
            $this->addFlash('success', $card->isArchived() ? 'archived card '.$card->getId() : 'unarchived card '.$card->getId());
        } else {
            $this->addFlash('error', 'CSRF token invalid');
        }
        $ref = $request->headers->get('referer', '/');

        return $this->redirect($ref);
    }
}
