<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Entity\SM2State;
use DateTime;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * @extends PersistentProxyObjectFactory<SM2State>
 */
final class SM2StateFactory extends PersistentProxyObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    public static function class(): string
    {
        return SM2State::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    protected function defaults(): array|callable
    {
        $now = new DateTime();

        return [
            'easeFactor' => 2.5,
            'intervalInMinutes' => self::faker()->numberBetween(0, 500),
            'repetitions' => self::faker()->numberBetween(0, 20),
            'nextReviewDate' => self::faker()->dateTimeInInterval('now', '+ 5days'),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(SM2State $sM2State): void {})
        ;
    }
}
