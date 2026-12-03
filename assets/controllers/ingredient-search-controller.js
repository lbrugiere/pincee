import { Controller } from '@hotwired/stimulus';
import TomSelect from 'tom-select';

export default class extends Controller {
    static targets = ['select', 'selected'];

    connect() {
        this.tomSelect = new TomSelect(this.selectTarget, {
            create: false,
            maxItems: null,
            maxOptions: 10,
            searchField: ['text'],
            placeholder: 'Rechercher un ingrédient...',
            closeAfterSelect: true,

            onItemAdd: () => this.renderSelected(),
            onItemRemove: () => this.renderSelected(),
        });

        this.renderSelected();
    }

    renderSelected() {
        this.selectedTarget.innerHTML = '';

        this.tomSelect.items.forEach(value => {
            const option = this.selectTarget.querySelector(
                `option[value="${CSS.escape(value)}"]`
            );

            if (!option) {
                return;
            }

            const tag = document.createElement('span');
            tag.classList.add('selected-ingredient');

            const name = document.createElement('span');
            name.textContent = option.textContent;

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.textContent = '×';
            removeButton.setAttribute(
                'aria-label',
                `Retirer ${option.textContent}`
            );

            removeButton.addEventListener('click', () => {
                this.tomSelect.removeItem(value);
            });

            tag.append(name, removeButton);
            this.selectedTarget.appendChild(tag);
        });
    }

    disconnect() {
        if (this.tomSelect) {
            this.tomSelect.destroy();
        }
    }
}