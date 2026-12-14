import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    connect() {
        this.collection = this.element.querySelector('[id$="_steps"]');
        this.prototype = this.collection.dataset.prototype;
        this.index = this.collection.children.length;

        Array.from(this.collection.children).forEach((row) => {
            row.classList.add('recipe-step-row');
            this.addRemoveButton(row);
        });
    }

    addRemoveButton(stepRow) {
        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.classList.add('btn', 'btn-outline-danger', 'recipe-step-remove');
        removeButton.textContent = '×';
        removeButton.setAttribute('aria-label', 'Supprimer cette étape');

        removeButton.addEventListener('click', () => {
            stepRow.remove();
        });

        stepRow.appendChild(removeButton);
    }

    add() {
        const prototype = this.prototype.replace(/__name__/g, this.index);
        const wrapper = document.createElement('div');

        wrapper.innerHTML = prototype.trim();

        const stepRow = wrapper.firstElementChild;
        stepRow.classList.add('recipe-step-row');

        this.addRemoveButton(stepRow);

        this.collection.appendChild(stepRow);

        this.index++;
    }
}
