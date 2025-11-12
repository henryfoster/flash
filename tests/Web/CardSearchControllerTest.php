<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Factory\CardFactory;
use App\Tests\Factory\DeckFactory;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Browser\Test\HasBrowser;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class CardSearchControllerTest extends KernelTestCase
{
    use HasBrowser;
    use Factories;
    use ResetDatabase;

    public function testCardSearchIndexControllerWithoutCards(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/card/search')
            ->assertSuccessful()
            ->assertSee('Search')
            ->assertNotSeeElement('table td')
        ;
    }

    public function testCardSearchIndexControllerWithCards(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
        'owner' => $user
        ]);

        $cards = CardFactory::createmany(35, [
            'deck' => $deck,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'my card'
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/card/search')
            ->assertSuccessful()
            ->assertSee('Search')
            ->assertSeeElement('table td')
            ->assertSee('Previous')
            ->assertSee('Next')
            ->fillField('card_search_searchString', 'my card')
            ->click('Search')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertSee('My card')
            ->assertSeeIn('tr:last-child td:first-child', (string)$card->getId())
        ;
    }

    public function testCardSearchIndexControllerOnlyStarred(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user
        ]);

        CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'starred',
            'star' => true
        ]);

        CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'not star',
            'star' => false
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/card/search')
            ->assertSuccessful()
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertSeeElement('td:contains("starred")')
            ->assertSeeElement('td:contains("not star")')
            ->selectFieldOption('card_search_starred', "1")
            ->click('Search')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertSee('starred')
            ->assertNotSeeElement('tr td:contains("not star")')
            ->selectFieldOption('card_search_starred', "0")
            ->click('Search')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertNotSeeElement('tr td:contains("starred")')
            ->assertSeeElement('td:contains("not star")')
        ;
    }
}
