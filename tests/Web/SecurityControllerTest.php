<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Browser\Test\HasBrowser;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class SecurityControllerTest extends KernelTestCase
{
    use HasBrowser;
    use Factories;
    use ResetDatabase;

    public function testSpacedRepetitionController(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
            'password' => 'test1',
        ]);

        $this->browser()
            ->visit('/')
            ->followRedirect(1)
            ->assertOn('/login')
            ->fillField('Your email', $user->getEmail())
            ->fillField('Password', 'test1')
            ->click('Sign in')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/')
            ->assertSee('Welcome back, '.$user->getEmail())
            ->assertSee('Logout')
            ->click('Logout')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/login')
            ->visit('/decks')
            ->followRedirect(1)
            ->assertOn('/login')
        ;
    }
}
