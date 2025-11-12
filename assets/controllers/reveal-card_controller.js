import { Controller } from '@hotwired/stimulus';
import 'trix/dist/trix.min.css';

export default class extends Controller {
  // Targets: front/back cards, rating buttons, hint/example cards, mobile button
  static targets = ['front', 'back', 'rating', 'button', 'hint', 'example', 'mobileButton'];
  
  connect() {
    console.log('connected reveal card controller');
    this.setupKeyboardShortcuts();
    // Initial state: showing question side
    this.showingAnswer = false;
  }

  disconnect() {
    this.removeKeyboardShortcuts();
  }

  setupKeyboardShortcuts() {
    this.keyboardHandler = this.handleKeyboard.bind(this);
    document.addEventListener('keydown', this.keyboardHandler);
  }

  removeKeyboardShortcuts() {
    if (this.keyboardHandler) {
      document.removeEventListener('keydown', this.keyboardHandler);
    }
  }

  handleKeyboard(event) {
    // Space bar flips between question and answer
    if (event.code === 'Space') {
      event.preventDefault();
      this.toggleCard();
    }
  }

  toggleCard() {
    if (this.showingAnswer) {
      // Switch back to question side
      this.frontTarget.classList.remove('hidden');        // Show question card
      this.backTarget.classList.add('hidden');            // Hide answer card
      this.ratingTargets.forEach(rating => rating.classList.add('hidden')); // Hide rating buttons
      this.mobileButtonTarget.classList.remove('hidden'); // Show mobile flip button
      this.updateMobileButtonText(false);
      this.showingAnswer = false;
    } else {
      // Switch to answer side
      this.frontTarget.classList.add('hidden');           // Hide question card
      this.backTarget.classList.remove('hidden');         // Show answer card
      this.ratingTargets.forEach(rating => rating.classList.remove('hidden')); // Show rating buttons
      this.mobileButtonTarget.classList.add('hidden');    // Hide mobile flip button (shown below ratings instead)
      this.updateMobileButtonText(true);
      this.showingAnswer = true;
    }
  }

  updateMobileButtonText(showingAnswer) {
    // Toggle button text between "Reveal Answer" and "Back to Question"
    const showAnswerSpan = document.querySelector('.show-answer');
    const showQuestionSpan = document.querySelector('.show-question');
    
    if (showAnswerSpan && showQuestionSpan) {
      if (showingAnswer) {
        showAnswerSpan.classList.add('hidden');      // Hide "Reveal Answer" text
        showQuestionSpan.classList.remove('hidden'); // Show "Back to Question" text
      } else {
        showAnswerSpan.classList.remove('hidden');   // Show "Reveal Answer" text
        showQuestionSpan.classList.add('hidden');    // Hide "Back to Question" text
      }
    }
  }

  revealHint(event) {
    // Toggle hint card visibility (shown below question)
    this.hintTarget.classList.toggle('hidden');
  }

  revealExample(event) {
    // Toggle example/explanation card visibility (shown below answer)
    this.exampleTarget.classList.toggle('hidden');
  }

  reveal() {
    this.toggleCard();
  }

  preventReveal(event) {
    event.stopPropagation();
  }
}
