import { Controller } from '@hotwired/stimulus';
import TomSelect from 'tom-select';

export default class extends Controller {
    connect() {
        if (this.element.tomselect) {
            return;
        }
        
        this.element.classList.remove('form-select');
        this.tomSelect = new TomSelect(this.element, {
            create: false,
            placeholder: 'Rechercher un ingrédient...',
            maxOptions: 10,
            searchField: ['text'],
            closeAfterSelect: true,
        });
    }

    disconnect() {
        if (this.tomSelect) {
            this.tomSelect.destroy();
        }
    }
}