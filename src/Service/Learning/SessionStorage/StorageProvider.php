<?php

declare(strict_types=1);

namespace App\Service\Learning\SessionStorage;

use App\Exception\Infrastructure\StorageException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RequestStack;

class StorageProvider implements StorageInterface
{
    /**
     * @param iterable<RequestAwareStorageInterface> $storages
     */
    public function __construct(
        #[AutowireIterator(tag: 'app.storage_interface')]
        private iterable $storages,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function store(string $key, mixed $value): void
    {
        $this->getStorage()->store($key, $value);
    }

    public function retrieve(string $key, mixed $default = null): mixed
    {
        return $this->getStorage()->retrieve($key, $default);
    }

    public function delete(string $key): void
    {
        $this->getStorage()->delete($key);
    }

    public function getStorage(): StorageInterface
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            throw StorageException::noRequestFound();
        }
        foreach ($this->storages as $storage) {
            if ($storage->supports($request)) {
                return $storage;
            }
        }
        throw StorageException::noSuitableProviderFound();
    }
}
