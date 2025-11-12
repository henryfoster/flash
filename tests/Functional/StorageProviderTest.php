<?php
declare(strict_types=1);

namespace App\Tests\Functional;

use App\Service\Learning\SessionStorage\StorageInterface;
use App\Service\Learning\SessionStorage\WebStorage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class StorageProviderTest extends KernelTestCase
{
    public function testWebStorageInjected()
    {
        // Create a mock request
        $request = Request::create('/test');

        $requestStack = static::getContainer()->get(RequestStack::class);
        $requestStack->push($request);

        // note this only works when the interface is actually used somewhere in the code
        $storageProvider = static::getContainer()->get(StorageInterface::class);

        $this->assertInstanceOf(WebStorage::class, $storageProvider->getStorage());
    }
}
