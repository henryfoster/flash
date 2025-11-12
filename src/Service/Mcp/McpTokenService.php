<?php

declare(strict_types=1);

namespace App\Service\Mcp;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class McpTokenService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function createMcpToken(User $user): string
    {
        $token = 'mcp_'.bin2hex(random_bytes(32));
        $user->setMcpApiToken($token);
        $this->entityManager->flush();

        return $token;
    }
}
