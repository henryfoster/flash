<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\CardSearchType;
use App\Model\CardSearchFilter;
use App\Repository\CardRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

class CardSearchController extends AbstractController
{
    #[Route('/card/search', name: 'app_card_search', methods: ['POST', 'GET'])]
    public function index(
        Request $request,
        CardRepository $cardRepository,
        PaginatorInterface $paginator,
        #[Autowire(param: 'app.extended_pagination_limit')]
        int $paginationLimit,
        #[MapQueryParameter(filter: FILTER_VALIDATE_INT)]
        int $page = 1,
    ): Response {
        /** @var User $loggedInUser */
        $loggedInUser = $this->getUser();

        $cardSearchFilter = new CardSearchFilter($loggedInUser);

        $form = $this->createForm(CardSearchType::class, $cardSearchFilter);

        $form->handleRequest($request);

        $pagination = $paginator->paginate(
            $cardRepository->getQueryBuilderForCardSearch($cardSearchFilter),
            $page,
            $paginationLimit,
            [
                'defaultSortFieldName' => 'c.createdAt',
                'defaultSortDirection' => 'desc',
            ]
        );

        return $this->render('card/cardSearch.html.twig', [
            'pagination' => $pagination,
            'form' => $form,
        ]);
    }
}
