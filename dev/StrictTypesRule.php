<?php

declare(strict_types=1);

namespace App\Dev;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 */
class StrictTypesRule implements Rule
{
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $contents = file_get_contents($file);

        if ($contents === false) {
            return [];
        }

        // Check if declare(strict_types=1) is present
        if (strpos($contents, 'declare(strict_types=1)') === false) {
            return [
                RuleErrorBuilder::message('File is missing declare(strict_types=1)')
                    ->build()
            ];
        }

        return [];
    }
}
