import { Controller } from '@hotwired/stimulus';
import TomSelect from 'tom-select';

export default class extends Controller {
    connect() {
        if (this.element.tomselect) {
            return;
        }

        this.element.classList.remove('form-select');

        const container = this.element.closest('[data-ingredient-create-url]');

        this.tomSelect = new TomSelect(this.element, {
            create: (input, callback) => {
                fetch(container.dataset.ingredientCreateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': container.dataset.ingredientCsrfToken,
                    },
                    body: JSON.stringify({
                        name: input,
                    }),
                })
                    .then(async response => {
                        const data = await response.json();

                        if (!response.ok) {
                            throw new Error(data.error || 'Impossible de créer cet ingrédient.');
                        }

                        callback(data);
                    })
                    .catch(error => {
                        console.error(error);
                        alert(error.message);
                        callback();
                    });
            },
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
