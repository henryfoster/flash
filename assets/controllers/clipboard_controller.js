import { Controller } from '@hotwired/stimulus';
export default class extends Controller {
    static values = {
        url: String
    }

    copy() {
        navigator.clipboard.writeText(this.urlValue).then(() => {
            console.log('copied to clipboard')
        }, (err) => {
            console.error('Could not copy text: ', err);
            alert('Failed to copy link. Please try again.');
        });
    }
}
