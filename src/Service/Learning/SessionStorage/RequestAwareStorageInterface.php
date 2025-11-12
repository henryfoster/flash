<?php

declare(strict_types=1);

namespace App\Service\Learning\SessionStorage;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;

#[AutoconfigureTag('app.storage_interface')]
interface RequestAwareStorageInterface extends StorageInterface
{
    public function supports(Request $request): bool;
}
