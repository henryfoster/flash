<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\Mcp\McpTokenService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserProfileController extends AbstractController
{
    #[Route('/user/profile', name: 'app_user_profile')]
    public function index(
        #[Autowire(env: 'WEB_PUSH_PUBLIC')]
        string $webPushPublic,
    ): Response {
        return $this->render('user_profile/index.html.twig', [
            'controller_name' => 'UserProfileController',
            'user' => $this->getUser(),
            'webPushPublic' => $webPushPublic,
        ]);
    }

    #[Route('/user/mcp-create', name: 'app_user_mcp_create', methods: ['POST'])]
    public function createMcpApiToken(McpTokenService $mcpTokenService): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $mcpTokenService->createMcpToken($user);

        $this->addFlash('success', 'MCP API Token created');

        return $this->redirectToRoute('app_user_profile');
    }
}
