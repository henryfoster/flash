<?php

declare(strict_types=1);

namespace App\Service\Learning\SessionStorage;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class WebStorage implements RequestAwareStorageInterface
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function store(string $key, mixed $value): void
    {
        $this->requestStack->getSession()->set($key, $value);
    }

    public function retrieve(string $key, mixed $default = null): mixed
    {
        return $this->requestStack->getSession()->get($key, $default);
    }

    public function delete(string $key): void
    {
        $this->requestStack->getSession()->remove($key);
    }

    public function supports(Request $request): bool
    {
        return false === $request->headers->has('Authorization');
    }
}
