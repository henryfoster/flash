<?php

/**
 * Returns the importmap for this application.
 *
 * - "path" is a path inside the asset mapper system. Use the
 *     "debug:asset-map" command to see the full list of paths.
 *
 * - "entrypoint" (JavaScript only) set to true for any module that will
 *     be used as an "entrypoint" (and passed to the importmap() Twig function).
 *
 * The "importmap:require" command can be used to add new entries to this file.
 */
return [
    'app' => [
        'path' => './assets/app.js',
        'entrypoint' => true,
    ],
    '@symfony/stimulus-bundle' => [
        'path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js',
    ],
    '@hotwired/stimulus' => [
        'version' => '3.2.2',
    ],
    '@hotwired/turbo' => [
        'version' => '8.0.13',
    ],
    'stimulus-use' => [
        'version' => '0.52.3',
    ],
    'tom-select' => [
        'version' => '2.4.3',
    ],
    'tom-select/dist/css/tom-select.bootstrap5.css' => [
        'version' => '2.4.3',
        'type' => 'css',
    ],
    'prismjs' => [
        'version' => '1.30.0',
    ],
    'marked' => [
        'version' => '15.0.11',
    ],
    'js-confetti' => [
        'version' => '0.12.0',
    ],
    'prismjs/themes/prism.min.css' => [
        'version' => '1.30.0',
        'type' => 'css',
    ],
    'trix/dist/trix.min.css' => [
        'version' => '2.1.14',
        'type' => 'css',
    ],
    'prismjs/plugins/line-numbers/prism-line-numbers.css' => [
        'version' => '1.30.0',
        'type' => 'css',
    ],
    'prismjs/plugins/toolbar/prism-toolbar.css' => [
        'version' => '1.30.0',
        'type' => 'css',
    ],
    'prismjs/components/prism-markup-templating' => [
        'version' => '1.30.0',
    ],
    'prismjs/components/prism-php' => [
        'version' => '1.30.0',
    ],
    'prismjs/components/prism-sql' => [
        'version' => '1.30.0',
    ],
    'prismjs/components/prism-jsx' => [
        'version' => '1.30.0',
    ],
    'prismjs/plugins/line-numbers/prism-line-numbers' => [
        'version' => '1.30.0',
    ],
    'prismjs/plugins/toolbar/prism-toolbar' => [
        'version' => '1.30.0',
    ],
    'prismjs/plugins/copy-to-clipboard/prism-copy-to-clipboard' => [
        'version' => '1.30.0',
    ],
    'chart.js' => [
        'version' => '4.4.9',
    ],
    'webpush-client' => [
        'version' => '0.5.1',
    ],
    '@orchidjs/sifter' => [
        'version' => '1.1.0',
    ],
    '@orchidjs/unicode-variants' => [
        'version' => '1.1.2',
    ],
    '@kurkle/color' => [
        'version' => '0.3.4',
    ],
    'tom-select/dist/css/tom-select.default.min.css' => [
        'version' => '2.4.3',
        'type' => 'css',
    ],
    'flowbite' => [
        'version' => '3.1.2',
    ],
    '@popperjs/core' => [
        'version' => '2.11.8',
    ],
    'flowbite-datepicker' => [
        'version' => '1.3.2',
    ],
    'flowbite/dist/flowbite.min.css' => [
        'version' => '3.1.2',
        'type' => 'css',
    ],
    'tom-select/dist/css/tom-select' => [
        'version' => '2.4.3',
    ],
    'tom-select/dist/css/tom-select.css' => [
        'version' => '2.4.3',
        'type' => 'css',
    ],
];
