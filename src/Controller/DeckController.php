<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Deck;
use App\Entity\User;
use App\Form\DeckFormType;
use App\Repository\DeckRepository;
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

class DeckController extends AbstractController
{
    #[Route('/decks', name: 'app_deck_index')]
    public function index(
        DeckRepository $deckRepository,
        PaginatorInterface $paginator,
        #[Autowire(param: 'app.default_pagination_limit')]
        int $paginationLimit,
        #[MapQueryParameter(filter: FILTER_VALIDATE_INT)]
        int $page = 1,
    ): Response {
        /** @var User $loggedInUser */
        $loggedInUser = $this->getUser();

        $paginator = $paginator->paginate(
            $deckRepository->getDeckQueryBuilderForUser($loggedInUser),
            $page,
            $paginationLimit
        );

        return $this->render('deck/index.html.twig', [
            'pagination' => $paginator,
        ]);
    }

    #[Route('/deck/create', name: 'app_deck_create')]
    #[Route('/deck/edit/{id}', name: 'app_deck_edit')]
    #[IsGranted(DeckVoter::EDIT, 'deck')]
    public function edit(
        Request $request,
        DeckRepository $deckRepository,
        DeckStats $deckStats,
        ?Deck $deck = null,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(DeckFormType::class, $deck);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Deck $deck */
            $deck = $form->getData();
            $new = null === $deck->getId();
            $deck->setOwner($user);
            $deckRepository->save($deck);
            if ($new) {
                $this->addFlash('success', 'Deck created');
            } else {
                $this->addFlash('success', 'Deck updated');
            }

            return $this->redirectToRoute('app_deck_index', ['sort' => 'd.createdAt']);
        }

        $deckStatistics = null;
        if (null != $deck?->getId()) {
            $deckStatistics = $deckStats->getDeckStats($deck);
        }

        return $this->render('deck/edit.html.twig', [
            'form' => $form,
            'deck' => $deck,
            'deckStatistics' => $deckStatistics,
        ]);
    }

    #[Route('/deck/delete/{id}', name: 'app_deck_delete', methods: ['POST'])]
    #[IsGranted(DeckVoter::EDIT, 'deck')]
    public function delete(Deck $deck, Request $request, DeckRepository $deckRepository): RedirectResponse
    {
        $csrfToken = (string) $request->request->get('_token', '');
        if ($this->isCsrfTokenValid('delete'.$deck->getId(), $csrfToken)) {
            $deckRepository->remove($deck);
            $this->addFlash('error', 'Deck deleted');
        } else {
            $this->addFlash('error', 'CSRF token invalid');
        }

        return $this->redirectToRoute('app_deck_index');
    }

    #[Route('/deck/archive/{id}', name: 'app_deck_archive', methods: ['POST'])]
    #[IsGranted(DeckVoter::EDIT, 'deck')]
    public function archiveDeck(Deck $deck, Request $request, DeckRepository $deckRepository): RedirectResponse
    {
        $referer = $request->headers->get('referer');
        $token = (string) $request->request->get('_token', '');
        if ($this->isCsrfTokenValid('archive'.$deck->getId(), $token)) {
            $deck->setArchived(!$deck->isArchived());
            $deckRepository->save($deck);
            $this->addFlash('success', 'Deck archived');
        } else {
            $this->addFlash('error', 'CSRF token invalid');
        }

        return $this->redirect($referer ?? $this->generateUrl('app_deck_index'));
    }
}
