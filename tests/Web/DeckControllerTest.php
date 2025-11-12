<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Factory\DeckFactory;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Browser\Test\HasBrowser;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class DeckControllerTest extends KernelTestCase
{
    use HasBrowser;
    use Factories;
    use ResetDatabase;

    public function testDecksCollectionPageNoDecks(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);


        $this->browser()
            ->actingAs($user)
            ->visit('/decks')
            ->assertSuccessful()
            ->assertSee('New Deck')
            ->assertNotSee('Next')
            //->assertSeeIn('h5:contains("New Cards") + p', '0')
            ;
    }

    public function testDecksCollectionPage(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $decks = DeckFactory::createMany(11, [
            'owner' => $user,
        ]);

        $deck1Name = $decks[0]->getName();

        $this->browser()
            ->actingAs($user)
            ->visit('/decks')
            ->assertSuccessful()
            ->assertSee('New Deck')
            ->assertSee('Cards')
            ->assertSee($deck1Name)
        ;
    }

    public function testCantSeeOthersDecks(): void
    {
        $userOne = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $userWithoutDecks = UserFactory::createOne();

        $decks = DeckFactory::createMany(3, [
            'owner' => $userOne,
        ]);

        $userOnesDeck = $decks[0]->getName();

        $this->browser()
            ->actingAs($userOne)
            ->visit('/decks')
            ->assertSuccessful()
            ->assertSee($userOnesDeck)
            ->actingAs($userWithoutDecks)
            ->visit('/decks')
            ->assertSuccessful()
            ->assertNotSee($userOnesDeck)
        ;
    }

    public function testCreateDeck(): void
    {
        $user = UserFactory::createOne();

        $this->browser()
            ->actingAs($user)
            ->visit('/decks')
            ->click('New Deck')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/create')
            ->fillField('Name', 'Test Deck')
            ->click('Save')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/decks', ['path'])
            ->assertSee('Test Deck')
            ->assertSee('New Deck')
        ;
    }

    public function testEditDeck(): void
    {
        $user = UserFactory::createOne();

        $deck = DeckFactory::createOne([
            'owner' => $user,
            'name' => 'Test Deck',
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/decks')
            ->click('a[href="/deck/edit/'.$deck->getId().'"]')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/deck/edit/'.$deck->getId())
            ->assertElementAttributeContains('input#deck_form_name', 'value', $deck->getName())
            ->fillField('Name', 'MyDeck')
            ->click('Save')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertOn('/decks', ['path'])
            ->assertSee('MyDeck')
        ;
    }

    public function testDeleteDeck(): void
    {
        $user = UserFactory::createOne();

        $deck = DeckFactory::createOne([
            'owner' => $user,
            'name' => 'Test Deck',
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/decks')
            ->assertSeeElement('form[action="/deck/delete/'.$deck->getId().'"]')
            ->click('form[action="/deck/delete/'.$deck->getId().'"] > button[type="submit"]')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertSee('Deck deleted')
            ->assertOn('/decks', ['path'])
            ->assertNotSee('Test Deck')
        ;
    }

    public function testArchiveDeck(): void
    {
        $user = UserFactory::createOne();

        $deck = DeckFactory::createOne([
            'owner' => $user,
            'name' => 'Test Deck',
        ]);
        $this->assertFalse($deck->isArchived());

        $this->browser()
            ->actingAs($user)
            ->visit('/decks')
            ->click('form[action="/deck/archive/'.$deck->getId().'"] > button[type="submit"]')
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertSee('Deck archived')
            ->assertOn('/decks', ['path'])
        ;

        $this->assertTrue($deck->isArchived());
    }

    public function testArchiveDeckWithInvalidCSRF(): void
    {
        $user = UserFactory::createOne();

        $deck = DeckFactory::createOne([
            'owner' => $user,
            'name' => 'Test Deck',
        ]);
        $this->assertFalse($deck->isArchived());

        $this->browser()
            ->actingAs($user)
            ->visit('/decks')
            ->request('POST', '/deck/archive/'.$deck->getId(), [
                'deck_form' => [
                    '_token' => 'invalid-token'
                ]
            ])
            ->followRedirect(1)
            ->assertSuccessful()
            ->assertSee('CSRF token invalid')
            ->assertOn('/decks', ['path'])
        ;

        $this->assertFalse($deck->isArchived());
    }
}
