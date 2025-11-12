<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Factory\CardFactory;
use App\Tests\Factory\DeckFactory;
use App\Tests\Factory\SM2StateFactory;
use App\Tests\Factory\UserFactory;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Browser\HttpOptions;
use Zenstruck\Browser\Test\HasBrowser;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;
use function explode;

class CardControllerTest extends KernelTestCase
{
    use HasBrowser;
    use Factories;
    use ResetDatabase;

    public function testCardsIndexControllerWithoutCards(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertNotSeeElement('table td')
        ;
    }

    public function testCardsIndexControllerWithCards(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        // creating 1 non-due card
        CardFactory::createMany(1, [
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('tomorrow'),
                'previousReviewDate' => new DateTime('-2 days'),
            ]),
        ]);

        // creating 3 due cards
        $dueCards = CardFactory::createMany(3, [
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('yesterday'),
                'previousReviewDate' => new DateTime('-2 days'),
            ]),
        ]);

        // creating two new cards
        CardFactory::createMany(2, [
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 hour'),
                'previousReviewDate' => null,
            ]),
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertSeeElement('table td')
            ->assertSee('New Cards: 2')
            ->assertSee('Due: 5')
            ->assertSee(explode(' ', $dueCards[0]->getFrontContent())[0])
            ->assertElementCount('table tr', 7) // 6 cards + 1 table-header
        ;
    }

    public function testCreateCard(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertNotSeeElement('table td')
            ->assertSee('New Cards: 0')
            ->assertSee('Due: 0')
            ->fillField('card_form_frontContent', 'my question')
            ->fillField('card_form_backContent', 'my answer')
            ->click('Add')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/'.$deck->getId().'/cards')
            ->assertSee('My Question')
            ->assertSee('My Answer')
            ->use(function (Crawler $crawler) {
                $td = $crawler->filter('td:contains("my question")')->first();
                $tr = $td->closest('tr');
                $id = $tr->filter('td')->first()->text();
                $this->assertEquals('1', $id);
            })
        ;
    }

    public function testUpdateCard(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
           'deck' => $deck,
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->click('a[href="/deck/'.$deck->getId().'/card/'.$card->getId().'"]')
            ->followRedirect(1)
            ->assertSeeIn('#card_form_frontContent', $card->getFrontContent())
            ->assertSeeIn('#card_form_backContent', $card->getBackContent())
            ->fillField('card_form_frontContent', 'edited front content')
            ->fillField('card_form_backContent', 'edited back content')
            ->click('Save')
            ->followRedirect(1)
            ->assertSee('Card updated.')
            ->click('a[href="/deck/'.$deck->getId().'/card/'.$card->getId().'"]')
            ->followRedirect(1)
            ->assertSeeIn('#card_form_frontContent', 'edited front content')
            ->assertSeeIn('#card_form_backContent', 'edited back content')
        ;
    }

    public function testCreateCardInvalidCSRF(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertNotSeeElement('table td')
            ->assertSee('New Cards: 0')
            ->assertSee('Due: 0')
            ->post( '/deck/'.$deck->getId().'/cards', [
                'body' => [
                    'card_form' => [
                        'deck' => $deck->getId(),
                        'frontContent' => 'question',
                        'backContent' => 'answer',
                        '_token' => 'invalid',
                    ],
                ],
            ])
            ->followRedirect(1)
            ->assertOn('/deck/'.$deck->getId().'/cards')
            ->assertSee('The CSRF token is invalid.')
        ;
    }

    public function testDeleteCard(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'my question',
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertSee('my question')
            ->click('form[action="/card/'.$card->getId().'/delete"] button[type="submit"]')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/'.$deck->getId().'/cards')
            ->assertNotSee('my question')
        ;
    }

    public function testDeleteCardWithInvalidCSRFToken(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'my question',
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertSee('my question')
            ->post('/card/'.$card->getId().'/delete', [
                'body' => [
                    '_token' => 'invalid',
                ]
            ])
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/'.$deck->getId().'/cards')
            ->assertSee('CSRF token invalid')
        ;
    }

    public function testStarCard(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'my question',
            'star' => false,
        ]);

        $this->assertFalse($card->isStar());

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertSee('my question')
            ->click('form[action="/card/'.$card->getId().'/star-toggle"] button[type="submit"]')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/'.$deck->getId().'/cards')
        ;

        $this->assertTrue($card->isStar());
    }

    public function testStarCardWithInvalidCsrf(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'my question',
            'star' => false,
        ]);

        $this->assertFalse($card->isStar());

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertSee('my question')
            ->post('/card/'.$card->getId().'/star-toggle', HttpOptions::create([
                'body' => [
                    '_token' => 'invalid',
                ]
            ]))
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertSee('CSRF token invalid')
        ;

        $this->assertFalse($card->isStar());
    }

    public function testArchiveCard(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'my question',
            'archived' => false,
        ]);

        $this->assertFalse($card->isArchived());

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertSee('my question')
            ->click('form[action="/card/'.$card->getId().'/archive-toggle"] button[type="submit"]')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/'.$deck->getId().'/cards')
        ;

        $this->assertTrue($card->isArchived());
    }

    public function testArchiveCardWithInvalidCsrfToken(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'frontContent' => 'my question',
            'archived' => false,
        ]);

        $this->assertFalse($card->isArchived());

        $this->browser()
            ->actingAs($user)
            ->visit('/deck/'.$deck->getId().'/cards')
            ->assertSuccessful()
            ->assertSee('Deck '.$deck->getName())
            ->assertSee('my question')
            ->post('/card/'.$card->getId().'/archive-toggle', HttpOptions::create([
                'body' => [
                    '_token' => 'invalid',
                ]
            ]))
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/'.$deck->getId().'/cards')
            ->assertSee('CSRF token invalid')
        ;

        $this->assertFalse($card->isArchived());
    }
}
