// assets/controllers/markdown-render_controller.js
import { Controller } from '@hotwired/stimulus';
import { marked } from 'marked';
import Prism from 'prismjs';

export default class extends Controller {
  static targets = ["content"]

  connect() {
    this.initializePrismPlugins();
    this.render();
  }

  initializePrismPlugins() {
    if (!Prism.plugins.toolbar.registerButton['copy-to-clipboard']) {
      Prism.plugins.toolbar.registerButton('copy-to-clipboard', function (env) {
        const linkCopy = document.createElement('button');
        linkCopy.textContent = 'Copy';

        linkCopy.addEventListener('click', function () {
          if (navigator.clipboard) {
            navigator.clipboard.writeText(env.element.textContent).then(function() {
              linkCopy.textContent = 'Copied!';
              setTimeout(function() {
                linkCopy.textContent = 'Copy';
              }, 2000);
            }, function() {
              linkCopy.textContent = 'Error';
            });
          }
        });

        return linkCopy;
      });
    }
  }

  render() {
    // Decode HTML entities first
    let markdown = this.contentTarget.innerHTML;
    console.log(markdown);
    //markdown = markdown.replace(/&gt;/g, '>').replace(/&lt;/g, '<').replace(/&amp;/g, '&');
    const textarea = document.createElement('textarea');
    textarea.innerHTML = markdown;
    markdown = textarea.value;

    // Use marked to convert markdown to HTML
    const html = marked(markdown, {
      highlight: function(code, lang) {
        if (Prism.languages[lang]) {
          return Prism.highlight(code, Prism.languages[lang], lang);
        } else {
          return code;
        }
      },
      langPrefix: 'language-'
    });

    // Set the HTML content
    this.contentTarget.innerHTML = html;

    // Add line-numbers class to pre elements
    this.contentTarget.querySelectorAll('pre').forEach((block) => {
      block.classList.add('line-numbers');
    });

    // Manually trigger Prism highlighting for each code block
    this.contentTarget.querySelectorAll('pre code').forEach((block) => {
      Prism.highlightElement(block);
    });
  }
}
