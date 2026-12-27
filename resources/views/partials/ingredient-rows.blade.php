@php
    $required = $required ?? false;

    if (old('ingredients') !== null) {
        $iterations = old('ingredients');
    } elseif (isset($ingredients)) {
        $iterations = $ingredients;
    } else {
        $iterations = collect([[]]);
    }
@endphp

<p class="mb-2 text-xs text-gray-400">
    Порядок: стрелки <span class="font-medium text-gray-500">↑</span> <span class="font-medium text-gray-500">↓</span>
    или перетаскивание за <span class="font-medium text-gray-500">⠿</span> на компьютере.
    Новый ингредиент добавляется в начало списка.
</p>

<div id="ingredients-container" class="space-y-3">
    @foreach ($iterations as $index => $ingredient)
        @include('partials.ingredient-row', [
            'index' => $index,
            'ingredient' => $ingredient,
            'products' => $products,
            'required' => $required,
        ])
    @endforeach
</div>
<p class="sr-only" data-ingredient-reorder-status aria-live="polite"></p>

<template id="ingredient-row-template">
    @include('partials.ingredient-row', [
        'index' => 0,
        'ingredient' => null,
        'products' => $products,
        'required' => $required,
    ])
</template>

<script>
    const PRODUCT_SEARCH_URL = @json(route('products.search'));

    function initIngredientProductSearch(row) {
        if (row.dataset.searchInitialized === '1') {
            return;
        }
        row.dataset.searchInitialized = '1';

        const input = row.querySelector('.ingredient-product-search');
        const hidden = row.querySelector('.ingredient-product-id');
        const suggestions = row.querySelector('.ingredient-product-suggestions');
        const newFields = row.querySelector('.new-product-fields');

        if (!input || !hidden || !suggestions) {
            return;
        }

        let timer = null;
        let activeIndex = -1;

        function clearRowKbju() {
            delete row.dataset.calories;
            delete row.dataset.protein;
            delete row.dataset.fat;
            delete row.dataset.carbs;
        }

        function applyRowKbju(product) {
            row.dataset.calories = product.calories ?? '';
            row.dataset.protein = product.protein ?? '';
            row.dataset.fat = product.fat ?? '';
            row.dataset.carbs = product.carbs ?? '';
        }

        function notifyIngredientChange() {
            row.dispatchEvent(new Event('ingredient-changed', { bubbles: true }));
        }

        function render(items) {
            suggestions.innerHTML = '';

            const newButton = document.createElement('button');
            newButton.type = 'button';
            newButton.textContent = '🆕 Создать новый продукт';
            newButton.className = 'w-full px-3 py-2 text-left text-sm text-blue-600 hover:bg-blue-50 border-b border-gray-100';
            newButton.addEventListener('click', () => {
                hidden.value = 'new';
                input.value = '';
                clearRowKbju();
                newFields.classList.remove('hidden');
                suggestions.classList.add('hidden');
                suggestions.innerHTML = '';
                notifyIngredientChange();
                input.focus();
            });
            suggestions.appendChild(newButton);

            if (items.length === 0) {
                const empty = document.createElement('div');
                empty.textContent = 'Ничего не найдено';
                empty.className = 'px-3 py-2 text-sm text-gray-500';
                suggestions.appendChild(empty);
            }

            items.forEach((product) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.productId = product.id;
                button.dataset.productName = product.name;
                button.className = 'w-full px-3 py-2 text-left text-sm hover:bg-gray-100 flex items-baseline justify-between gap-2';
                button.innerHTML = `
                    <span class="text-gray-900">${product.name}${product.brand ? ' <span class="text-gray-500">— ' + product.brand + '</span>' : ''}</span>
                    <span class="text-xs text-gray-400 whitespace-nowrap">${Number(product.calories).toFixed(1)} ккал</span>
                `;
                button.addEventListener('click', () => selectProduct(product));
                suggestions.appendChild(button);
            });

            activeIndex = -1;
        }

        function selectProduct(product) {
            hidden.value = product.id;
            input.value = product.name;
            applyRowKbju(product);
            newFields.classList.add('hidden');
            suggestions.classList.add('hidden');
            suggestions.innerHTML = '';
            notifyIngredientChange();
            input.focus();
        }

        function fetchSuggestions(query) {
            const url = new URL(PRODUCT_SEARCH_URL, window.location.origin);
            if (query) {
                url.searchParams.set('q', query);
            }

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((response) => response.json())
                .then((data) => {
                    if (document.activeElement === input) {
                        render(data);
                        suggestions.classList.remove('hidden');
                    }
                })
                .catch(() => {
                    suggestions.classList.add('hidden');
                });
        }

        input.addEventListener('input', () => {
            if (hidden.value !== 'new' && hidden.value !== '') {
                hidden.value = '';
                clearRowKbju();
                notifyIngredientChange();
            }

            clearTimeout(timer);
            timer = setTimeout(() => fetchSuggestions(input.value.trim()), 300);
        });

        input.addEventListener('focus', () => {
            clearTimeout(timer);
            timer = setTimeout(() => fetchSuggestions(input.value.trim()), 150);
        });

        input.addEventListener('keydown', (e) => {
            const items = suggestions.querySelectorAll('button[data-product-id]');
            const newButton = suggestions.querySelector('button');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = Math.min(activeIndex + 1, items.length + 1);
                highlight(items, newButton);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                highlight(items, newButton);
            } else if (e.key === 'Enter') {
                const highlighted = suggestions.querySelector('.bg-blue-50');
                if (highlighted) {
                    e.preventDefault();
                    highlighted.click();
                }
            } else if (e.key === 'Escape') {
                suggestions.classList.add('hidden');
            }
        });

        function highlight(items, newButton) {
            const scrollables = [newButton, ...items];
            scrollables.forEach((el, i) => {
                if (el) {
                    el.classList.toggle('bg-blue-50', i === activeIndex);
                }
            });

            const target = scrollables[activeIndex];
            if (target) {
                target.scrollIntoView({ block: 'nearest' });
            }
        }

        document.addEventListener('click', (e) => {
            if (!row.contains(e.target)) {
                suggestions.classList.add('hidden');
            }
        });
    }

    function getIngredientRows(container) {
        if (!container) {
            return [];
        }

        return Array.from(container.children).filter((el) => el.classList.contains('ingredient-row'));
    }

    function renumberIngredientRows(container) {
        getIngredientRows(container).forEach((row, index) => {
            row.querySelectorAll('[name^="ingredients["]').forEach((el) => {
                const name = el.getAttribute('name');
                if (!name) {
                    return;
                }
                el.setAttribute('name', name.replace(/^ingredients\[\d+\]/, `ingredients[${index}]`));
            });
        });
    }

    function updateIngredientReorderControls(container) {
        if (!container) {
            return;
        }

        const rows = getIngredientRows(container);
        rows.forEach((row, index) => {
            const up = row.querySelector('[data-move-ingredient="up"]');
            const down = row.querySelector('[data-move-ingredient="down"]');
            const remove = row.querySelector('[data-remove-ingredient]');
            const isFirst = index === 0;
            const isLast = index === rows.length - 1;
            const isOnly = rows.length <= 1;

            if (up) {
                up.disabled = isFirst;
                up.title = isFirst ? 'Ингредиент уже первый' : 'Переместить выше';
            }
            if (down) {
                down.disabled = isLast;
                down.title = isLast ? 'Ингредиент уже последний' : 'Переместить ниже';
            }
            if (remove) {
                remove.disabled = isOnly;
                remove.title = isOnly ? 'Должен остаться хотя бы один ингредиент' : 'Удалить ингредиент';
            }
        });
    }

    function refreshIngredientRows(container) {
        renumberIngredientRows(container);
        updateIngredientReorderControls(container);
    }

    window.refreshIngredientRows = refreshIngredientRows;

    function highlightIngredientRow(row) {
        row.style.backgroundColor = '#eff6ff';
        row.style.boxShadow = '0 0 0 2px #93c5fd';
        window.setTimeout(() => {
            row.style.backgroundColor = '';
            row.style.boxShadow = '';
        }, 450);
    }

    function announceIngredientMove(row, rows) {
        const status = document.querySelector('[data-ingredient-reorder-status]');
        if (!status) {
            return;
        }

        const index = rows.indexOf(row);
        if (index === -1) {
            return;
        }

        const search = row.querySelector('.ingredient-product-search');
        const newName = row.querySelector('[name$="[new_name]"]');
        const name = String((search && search.value) || (newName && newName.value) || '').trim() || 'Ингредиент';
        status.textContent = `${name}: позиция ${index + 1} из ${rows.length}`;
    }

    function moveIngredientRow(row, direction) {
        const container = row ? row.parentElement : null;
        if (!container) {
            return;
        }

        const rows = getIngredientRows(container);
        const index = rows.indexOf(row);
        const targetIndex = index + direction;
        if (index === -1 || targetIndex < 0 || targetIndex >= rows.length) {
            return;
        }

        const hadFocus = row.contains(document.activeElement);
        const reference = direction < 0 ? rows[targetIndex] : (rows[targetIndex + 1] || null);
        container.insertBefore(row, reference);

        refreshIngredientRows(container);
        highlightIngredientRow(row);
        announceIngredientMove(row, getIngredientRows(container));
        container.dispatchEvent(new Event('ingredient-changed', { bubbles: true }));

        if (hadFocus) {
            const preferred = row.querySelector(`[data-move-ingredient="${direction < 0 ? 'up' : 'down'}"]`);
            const fallback = row.querySelector(`[data-move-ingredient="${direction < 0 ? 'down' : 'up'}"]`);
            const target = (preferred && !preferred.disabled) ? preferred : fallback;
            if (target && !target.disabled) {
                target.focus({ preventScroll: true });
            }
        }
    }

    function initIngredientReordering(container) {
        if (!container || container.dataset.reorderInitialized === '1') {
            return;
        }
        container.dataset.reorderInitialized = '1';

        let draggedRow = null;
        let placeholder = null;

        function clearPlaceholder() {
            if (placeholder && placeholder.parentNode) {
                placeholder.parentNode.removeChild(placeholder);
            }
        }

        function clearDragState() {
            if (draggedRow) {
                draggedRow.style.opacity = '';
                draggedRow.style.boxShadow = '';
            }
            draggedRow = null;
            clearPlaceholder();
        }

        container.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const moveButton = event.target.closest('[data-move-ingredient]');
            if (moveButton) {
                if (moveButton.disabled) {
                    return;
                }
                const row = moveButton.closest('.ingredient-row');
                if (!row) {
                    return;
                }
                const direction = moveButton.dataset.moveIngredient === 'up' ? -1 : 1;
                moveIngredientRow(row, direction);
                return;
            }

            const removeButton = event.target.closest('[data-remove-ingredient]');
            if (removeButton) {
                if (removeButton.disabled) {
                    return;
                }
                removeIngredientRow(removeButton);
            }
        });

        container.addEventListener('dragstart', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const handle = event.target.closest('.ingredient-drag-handle');
            if (!handle || !container.contains(handle)) {
                return;
            }

            const row = handle.closest('.ingredient-row');
            if (!row) {
                return;
            }

            draggedRow = row;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                try {
                    event.dataTransfer.setData('text/plain', 'ingredient');
                    event.dataTransfer.setDragImage(row, 24, 24);
                } catch (e) {
                    // Ignore setDragImage/setData errors in older browsers.
                }
            }

            row.style.opacity = '0.45';
            row.style.boxShadow = '0 0 0 2px #93c5fd';
        });

        container.addEventListener('dragover', (event) => {
            if (!draggedRow) {
                return;
            }

            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }

            const rows = getIngredientRows(container).filter((row) => row !== draggedRow);
            let targetRow = null;
            for (const row of rows) {
                const rect = row.getBoundingClientRect();
                if (event.clientY < rect.top + rect.height / 2) {
                    targetRow = row;
                    break;
                }
            }

            if (!placeholder) {
                placeholder = document.createElement('div');
                placeholder.className = 'h-1.5 rounded-full bg-blue-500/70 mx-1';
                placeholder.dataset.ingredientDropPlaceholder = '1';
            }

            if (targetRow) {
                if (placeholder.parentNode !== container || placeholder.nextElementSibling !== targetRow) {
                    container.insertBefore(placeholder, targetRow);
                }
            } else if (container.lastElementChild !== placeholder) {
                container.appendChild(placeholder);
            }
        });

        container.addEventListener('drop', (event) => {
            if (!draggedRow) {
                return;
            }

            event.preventDefault();

            const movedRow = draggedRow;
            if (placeholder && placeholder.parentNode === container) {
                container.insertBefore(movedRow, placeholder);
            }

            clearDragState();
            refreshIngredientRows(container);
            highlightIngredientRow(movedRow);
            announceIngredientMove(movedRow, getIngredientRows(container));
            container.dispatchEvent(new Event('ingredient-changed', { bubbles: true }));
        });

        container.addEventListener('dragend', clearDragState);

        container.addEventListener('dragleave', (event) => {
            if (!draggedRow) {
                return;
            }

            const related = event.relatedTarget;
            if (!(related instanceof Node) || !container.contains(related)) {
                clearPlaceholder();
            }
        });
    }

    function initIngredientRows() {
        const container = document.getElementById('ingredients-container');
        if (container) {
            refreshIngredientRows(container);
            initIngredientReordering(container);
        }

        document.querySelectorAll('.ingredient-row').forEach((row) => {
            initIngredientProductSearch(row);
        });
    }

    function makeIngredientRow() {
        const template = document.getElementById('ingredient-row-template');
        const clone = template.content.firstElementChild.cloneNode(true);
        let index = 0;

        document.querySelectorAll('#ingredients-container .ingredient-row [name^="ingredients["]').forEach((el) => {
            const match = el.getAttribute('name').match(/ingredients\[(\d+)\]/);
            if (match) {
                index = Math.max(index, Number(match[1]) + 1);
            }
        });

        clone.querySelectorAll('[name^="ingredients["]').forEach((el) => {
            const name = el.getAttribute('name');
            if (name) {
                el.setAttribute('name', name.replace(/ingredients\[\d+\]/, `ingredients[${index}]`));
            }
            if (el.tagName === 'SELECT') {
                el.selectedIndex = 0;
            } else {
                el.value = '';
            }
        });

        delete clone.dataset.calories;
        delete clone.dataset.protein;
        delete clone.dataset.fat;
        delete clone.dataset.carbs;

        const newFields = clone.querySelector('.new-product-fields');
        if (newFields) {
            newFields.classList.add('hidden');
        }

        const suggestions = clone.querySelector('.ingredient-product-suggestions');
        if (suggestions) {
            suggestions.classList.add('hidden');
            suggestions.innerHTML = '';
        }

        initIngredientProductSearch(clone);

        return clone;
    }

    function addIngredientRow() {
        const container = document.getElementById('ingredients-container');
        if (!container) {
            return;
        }

        container.prepend(makeIngredientRow());
        refreshIngredientRows(container);
        container.dispatchEvent(new Event('ingredient-changed', { bubbles: true }));
    }

    function removeIngredientRow(button) {
        const container = document.getElementById('ingredients-container');
        if (!container || !button) {
            return;
        }

        const rows = getIngredientRows(container);
        if (rows.length <= 1) {
            return;
        }

        const row = button.closest('.ingredient-row');
        if (!row || !container.contains(row)) {
            return;
        }

        const index = rows.indexOf(row);
        const hadFocus = row.contains(document.activeElement);
        row.remove();
        refreshIngredientRows(container);

        if (hadFocus) {
            const remaining = getIngredientRows(container);
            const nextRow = remaining[Math.min(index, remaining.length - 1)];
            const target = nextRow
                ? (nextRow.querySelector('[data-move-ingredient]:not(:disabled)') || nextRow.querySelector('[data-remove-ingredient]:not(:disabled)'))
                : null;
            if (target) {
                target.focus({ preventScroll: true });
            }
        }

        container.dispatchEvent(new Event('ingredient-changed', { bubbles: true }));
    }

    document.addEventListener('DOMContentLoaded', () => {
        initIngredientRows();
    });
</script>
