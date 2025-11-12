import { Controller } from '@hotwired/stimulus';
import { marked } from 'marked';
import Prism from 'prismjs';

export default class extends Controller {
  static targets = ["editor", "preview", "editorContainer", "previewContainer", "previewIcon", "editIcon"]

  connect() {
    this.initializePrismPlugins();
    this.render();
    this.editorTarget.addEventListener('keydown', this.handleTabKey.bind(this));
    this.editorTarget.addEventListener('dragover', this.handleDragOver.bind(this));
    this.editorTarget.addEventListener('drop', this.handleDrop.bind(this));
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
      console.log('test')
    const markdown = this.editorTarget.value;
    const html = marked(markdown, {});
    this.previewTarget.innerHTML = html;
    // Add line-numbers class to pre elements
    this.previewTarget.querySelectorAll('pre').forEach((block) => {
      block.classList.add('line-numbers');
    });
    // Manually trigger Prism highlighting
    this.previewTarget.querySelectorAll('pre code').forEach((block) => {
      Prism.highlightElement(block);
    });
  }

  toggleView() {
    this.editorContainerTarget.classList.toggle('hidden');
    this.previewContainerTarget.classList.toggle('hidden');

    // Toggle between the two SVG icons
    this.previewIconTarget.classList.toggle('hidden');
    this.editIconTarget.classList.toggle('hidden');
  }

  handleTabKey(event) {
    if (event.key === 'Tab') {
      event.preventDefault();
      const start = this.editorTarget.selectionStart;
      const end = this.editorTarget.selectionEnd;
      this.insertText('    ', start, end);
      this.editorTarget.selectionStart = this.editorTarget.selectionEnd = start + 4;
    }
  }

    handleDragOver(event) {
        console.log('Drag over event triggered');
        event.preventDefault();
        event.stopPropagation();
        event.dataTransfer.dropEffect = 'copy';
    }

    handleDrop(event) {
        console.log('Drop event triggered');
        event.preventDefault();
        event.stopPropagation();

        const files = event.dataTransfer.files;
        if (files.length > 0 && files[0].type.startsWith('image/')) {
            console.log('Image file detected, attempting upload');
            this.uploadImage(files[0], event.target.selectionStart);
        } else {
            console.log('No image file detected');
        }
    }

    async uploadImage(file, position) {
        const formData = new FormData();
        formData.append('file', file);

        try {
            const response = await fetch('/media-object-upload', {
                method: 'POST',
                body: formData,
            });

            if (!response.ok) {
                throw new Error('Upload failed');
            }

            const data = await response.json();
            const imageMarkdown = `![${file.name}](${data.link})`;
            this.insertText(imageMarkdown, position, position);
        } catch (error) {
            console.error('Error uploading image:', error);
        }
    }

    insertCodeBlock(language) {
        const textarea = this.editorTarget;
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selectedText = textarea.value.substring(start, end);

        if (!selectedText) {
            // If no text is selected, create an empty code block and place cursor inside
            const replacement = `\`\`\`${language}\n\n\`\`\``;
            this.insertText(replacement, start, end);
            // Place cursor on the empty line between the backticks
            const cursorPosition = start + language.length + 4;
            this.setSelectionRange(cursorPosition, cursorPosition);
        } else {
            // If text is selected, wrap it in a code block and add a new line after
            const replacement = `\`\`\`${language}\n${selectedText}\n\`\`\`\n`;
            this.insertText(replacement, start, end);
            // Place cursor on the new line after the code block
            const cursorPosition = start + replacement.length;
            this.setSelectionRange(cursorPosition, cursorPosition);
        }
    }

  bold() { this.wrapText('**', '**'); }
  italic() { this.wrapText('*', '*'); }
  h1() { this.prependLine('# '); }
  h2() { this.prependLine('## '); }
  ul() { this.prependLine('- '); }
  ol() { this.prependLine('1. '); }
  code() { this.wrapText('`', '`'); }
  link() { this.wrapText('[', '](http://example.com)'); }
  image() { this.wrapText('![', '](http://example.com/image.jpg)'); }
  codeBlockJs() { this.insertCodeBlock('js'); }
  codeBlockPhp() { this.insertCodeBlock('php'); }
  codeBlockCss() { this.insertCodeBlock('css'); }
  codeBlockSql() { this.insertCodeBlock('sql'); }

  wrapText(before, after) {
    const textarea = this.editorTarget;
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selectedText = textarea.value.substring(start, end);
    const replacement = before + (selectedText || 'text') + after;

    this.insertText(replacement, start, end);
    this.setSelectionRange(start + before.length, start + before.length + (selectedText || 'text').length);
  }

  prependLine(text) {
    const textarea = this.editorTarget;
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const value = textarea.value;

    let lineStart = start;
    while (lineStart > 0 && value.charAt(lineStart - 1) !== '\n') {
      lineStart--;
    }

    let lineEnd = end;
    while (lineEnd < value.length && value.charAt(lineEnd) !== '\n') {
      lineEnd++;
    }

    const currentLine = value.substring(lineStart, lineEnd);
    const indentation = currentLine.match(/^\s*/)[0];

    if (start === end) {
      const replacement = indentation + text;
      this.insertText(replacement, lineStart, lineStart);
      this.setSelectionRange(lineStart + replacement.length, lineStart + replacement.length);
    } else {
      const selectedText = value.substring(start, end);
      const lines = selectedText.split('\n');
      const newLines = lines.map(line => indentation + text + line.trim());
      const replacement = newLines.join('\n');

      this.insertText(replacement, lineStart, lineEnd);
      this.setSelectionRange(lineStart, lineStart + replacement.length);
    }
  }

  insertText(text, start, end) {
    const textarea = this.editorTarget;
    const value = textarea.value;
    const beforeText = value.substring(0, start);
    const afterText = value.substring(end);

    textarea.value = beforeText + text + afterText;

    this.setSelectionRange(start + text.length, start + text.length);
    this.render();

    // Dispatch an input event to ensure any listeners are triggered
    const event = new Event('input', { bubbles: true, cancelable: true });
    textarea.dispatchEvent(event);
  }

  setSelectionRange(start, end) {
    const textarea = this.editorTarget;
    textarea.focus();
    textarea.setSelectionRange(start, end);
  }
}
