<?php

declare(strict_types=1);

namespace App\Service\Learning\LearningAlgorithm;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

readonly class SpacedRepetitionAlgorithmProvider
{
    /**
     * @param iterable<SpacedRepetitionAlgorithmInterface> $algorithms
     */
    public function __construct(
        #[AutowireIterator(tag: 'app.spaced_repetition_algorithm')]
        private iterable $algorithms,
    ) {
    }

    public function getAlgorithm(string $algorithmKey): SpacedRepetitionAlgorithmInterface
    {
        $names = [];
        /** @var SpacedRepetitionAlgorithmInterface $algorithm */
        foreach ($this->algorithms as $algorithm) {
            $names[] = $algorithm->getKey();
            if ($algorithmKey === $algorithm->getKey()) {
                return $algorithm;
            }
        }
        throw new InvalidArgumentException('Unknown Algorithm: '.$algorithmKey.'. Supported algorithms are:'.implode(', ', $names));
    }
}
