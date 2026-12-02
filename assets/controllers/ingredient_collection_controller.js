
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    connect() {
        this.collection = this.element.querySelector('[id$="_recipeIngredients"]');
        this.prototype = this.collection.dataset.prototype;
        this.index = this.collection.children.length;

        this.form = this.element.closest('form');

        // Écouter les changements d'ingrédients
        this.handleChange = () => this.validateDuplicates();
        this.handleSubmit = (event) => {
            if (!this.validateDuplicates()) {
                event.preventDefault();
            }
        };

        this.collection.addEventListener('change', this.handleChange);
        this.form.addEventListener('submit', this.handleSubmit);

        // Ajouter les boutons de suppression aux lignes existantes
        this.collection.querySelectorAll('.recipe-ingredient-row').forEach((row) => {
            this.addRemoveButton(row);
        });
    }

    disconnect() {
        this.collection.removeEventListener('change', this.handleChange);
        this.form.removeEventListener('submit', this.handleSubmit);
    }

    validateDuplicates() {
        const selects = this.collection.querySelectorAll(
            'select[name$="[ingredient]"]'
        );

        const selectedIngredients = new Map();

        // Supprimer les anciens messages
        selects.forEach((select) => {
            const field = select.closest('.ingredient-field') || select.parentElement;
            const oldError = field.querySelector('.ingredient-error');

            if (oldError) {
                oldError.remove();
            }

            select.removeAttribute('aria-invalid');
        });

        let hasDuplicates = false;

        selects.forEach((select) => {
            const value = select.value;

            if (!value) {
                return;
            }

            if (selectedIngredients.has(value)) {
                hasDuplicates = true;

                select.setAttribute('aria-invalid', 'true');

                const field = select.closest('.ingredient-field')
                    || select.parentElement;

                const error = document.createElement('small');
                error.classList.add('ingredient-error', 'text-danger');
                error.textContent = 'Cet ingrédient est déjà présent dans la recette.';

                field.appendChild(error);
            } else {
                selectedIngredients.set(value, select);
            }
        });

        return !hasDuplicates;
    }

    addRemoveButton(ingredientRow) {
        const fieldset = ingredientRow.closest('fieldset');

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.classList.add('btn', 'btn-outline-danger', 'ingredient-remove');
        removeButton.textContent = '×';
        removeButton.setAttribute('aria-label', 'Supprimer cet ingrédient');

        removeButton.addEventListener('click', () => {
            fieldset.remove();
            this.validateDuplicates();
        });

        const removeContainer = document.createElement('div');
        removeContainer.classList.add('ingredient-remove-field');
        removeContainer.appendChild(removeButton);

        ingredientRow.appendChild(removeContainer);
    }

    add() {
        const prototype = this.prototype.replace(/__name__/g, this.index);
        const wrapper = document.createElement('div');

        wrapper.innerHTML = prototype.trim();

        const fieldset = wrapper.firstElementChild;
        const ingredientRow = fieldset.querySelector('.recipe-ingredient-row');

        this.addRemoveButton(ingredientRow);

        this.collection.appendChild(fieldset);

        this.index++;
    }
}
