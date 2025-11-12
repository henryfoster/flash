<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
;

return (new PhpCsFixer\Config())
    ->setRules([
        '@Symfony' => true,
        '@PSR2' => true,
        '@PSR12' => true,
        'global_namespace_import' => [
            'import_classes' => true, // https://cs.symfony.com/doc/rules/import/global_namespace_import.html
        ],
    ])
    ->setFinder($finder)
;
