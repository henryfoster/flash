<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Factory\CardFactory;
use App\Tests\Factory\DeckFactory;
use App\Tests\Factory\SM2StateFactory;
use App\Tests\Factory\UserFactory;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Browser\HttpOptions;
use Zenstruck\Browser\Test\HasBrowser;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class SpacedRepetitionControllerTest extends KernelTestCase
{
    use HasBrowser;
    use Factories;
    use ResetDatabase;

    public function testSpacedRepetitionController(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test1@test.de',
        ]);

        $deck1 = DeckFactory::createOne([
            'name' => 'deck1',
            'owner' => $user,
        ]);

        $cards1 = CardFactory::createMany(2, [
            'deck' => $deck1,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 days')
            ]),
        ]);

        $deck2 = DeckFactory::createOne([
            'owner' => $user,
            'name' => 'deck2',
        ]);

        $cards2 = CardFactory::createMany(1, [
            'deck' => $deck2,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 days')
            ]),
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/learn?algorithm=sm2_mode')
            ->assertSuccessful()
            ->assertSee('SM2 (long term learning mode)')
            ->post('/learn?algorithm=sm2_mode', HttpOptions::create([
                'body' => [
                    'select_decks' => [
                        'decks' => [$deck1->getId(), $deck2->getId()],
                        'cardCount' => 5,
                        '_token' => 'csrf-token'
                    ],
                ],
            ]))
            ->followRedirect(1)
            ->assertOn('/learn/sm2_mode/next')
            ->assertSee('3/3 cards remaining')
            ->assertSee('Question')
            ->assertSee('Answer')
            ->assertSee('Easy')
            ->click('Easy')
            ->followRedirect(1)
            ->assertOn('/learn/sm2_mode/next')
            ->assertSee('2/3 cards remaining')
            ->click('Easy')
            ->followRedirect(1)
            ->assertOn('/learn/sm2_mode/next')
            ->assertSee('1/3 cards remaining')
            ->click('Easy')
            ->followRedirect(1)
            ->assertOn('/learn?algorithm=sm2_mode')
            ->assertSuccessful()
            ->assertSee('Last Result')
            ->assertSee('You studied 3 / 3 cards in your last session!')
            ->assertSee('Training finished!')
        ;

        // verify that the next due review date is in the future
        $this->assertGreaterThan(new DateTime(),$cards1[0]->getSm2State()->getNextReviewDate());
        $this->assertGreaterThan(new DateTime(),$cards1[1]->getSm2State()->getNextReviewDate());
        $this->assertGreaterThan(new DateTime(),$cards2[0]->getSm2State()->getNextReviewDate());
    }

    public function testRateCardWithInvalidRating(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'name' => 'test deck',
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 days')
            ]),
        ]);

        // Test invalid string input - should redirect with flash message
        $this->browser()
            ->actingAs($user)
            ->visit('/learn?algorithm=sm2_mode')
            ->post('/learn?algorithm=sm2_mode', HttpOptions::create([
                'body' => [
                    'select_decks' => [
                        'decks' => [$deck->getId()],
                        'cardCount' => 1,
                        '_token' => 'csrf-token'
                    ],
                ],
            ]))
            ->followRedirect(1)
            ->post('/learn/sm2_mode/rate-card', HttpOptions::create([
                'body' => ['rating' => 'malicious_string'],
            ]))
            ->followRedirect()
            ->assertSuccessful()
            ->assertSee('Rating must be a number');
    }

    public function testRateCardWithInvalidRatingNumber(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'name' => 'test deck',
            'owner' => $user,
        ]);

        $card = CardFactory::createOne([
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 days')
            ]),
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/learn?algorithm=sm2_mode')
            ->post('/learn?algorithm=sm2_mode', HttpOptions::create([
                'body' => [
                    'select_decks' => [
                        'decks' => [$deck->getId()],
                        'cardCount' => 1,
                        '_token' => 'csrf-token'
                    ],
                ],
            ]))
            ->followRedirect(1)
            ->post('/learn/sm2_mode/rate-card', HttpOptions::create([
                'body' => ['rating' => '-1'],
            ]))
            ->followRedirect()
            ->assertSuccessful()
            ->assertSee('This value should be greater than or equal to');
    }

    public function testRateCardWithValidRatings(): void
    {
        $user = UserFactory::createOne([
            'email' => 'test@test.de',
        ]);

        $deck = DeckFactory::createOne([
            'name' => 'test deck',
            'owner' => $user,
        ]);

        $cards = CardFactory::createMany(5, [
            'deck' => $deck,
            'sm2State' => SM2StateFactory::new([
                'nextReviewDate' => new DateTime('-1 days')
            ]),
        ]);

        $this->browser()
            ->actingAs($user)
            ->visit('/learn?algorithm=sm2_mode')
            ->post('/learn?algorithm=sm2_mode', HttpOptions::create([
                'body' => [
                    'select_decks' => [
                        'decks' => [$deck->getId()],
                        'cardCount' => 5,
                        '_token' => 'csrf-token'
                    ],
                ],
            ]))
            ->followRedirect(1)
            ->post('/learn/sm2_mode/rate-card', HttpOptions::create([
                'body' => ['rating' => '5'],
            ]))
            ->followRedirect()
            ->assertSuccessful();
    }
}
