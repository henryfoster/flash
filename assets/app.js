/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */

//import 'bootstrap'; // not sure if it does anything
import './bootstrap.js'; // for starting stimulus
//import 'prismjs/themes/prism.min.css';
import './styles/prismjs.css';
import 'prismjs/plugins/line-numbers/prism-line-numbers.css';
import 'prismjs/plugins/toolbar/prism-toolbar.css';
// PrismJs todo: move this into the stimulus controller
import Prism from 'prismjs';
import 'prismjs/components/prism-markup-templating';
import 'prismjs/components/prism-php';
import 'prismjs/components/prism-sql';
//import 'prismjs/components/prism-smarty';
import 'prismjs/components/prism-jsx';
//import 'prismjs/components/prism-graphql';
// Add more languages as needed
import 'prismjs/plugins/line-numbers/prism-line-numbers';
import 'prismjs/plugins/toolbar/prism-toolbar';
import 'prismjs/plugins/copy-to-clipboard/prism-copy-to-clipboard';

// Initialize Prism
Prism.highlightAll();
console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

import '@popperjs/core';
import 'flowbite';
// to make flowbite work with turbo
import { initFlowbite } from 'flowbite';
document.addEventListener('turbo:render', () => {
    initFlowbite();
});
document.addEventListener('turbo:frame-render', () => {
    initFlowbite();
});
import './styles/app.css';
