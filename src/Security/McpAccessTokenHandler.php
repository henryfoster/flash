<?php

declare(strict_types=1);

namespace App\Security;

use App\Repository\UserRepository;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use SensitiveParameter;

readonly class McpAccessTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private UserRepository $userRepository)
    {
    }

    public function getUserBadgeFrom(#[SensitiveParameter] string $accessToken): UserBadge
    {
        $user = $this->userRepository->findOneBy(['mcpApiToken' => $accessToken]);

        if (!$user) {
            throw new BadCredentialsException('Invalid MCP Api Token');
        }

        return new UserBadge($user->getUserIdentifier());
    }
}
