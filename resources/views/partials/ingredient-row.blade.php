@php
    $ingredient = $ingredient ?? [];
    $isNew = ($ingredient['product_id'] ?? old("ingredients.{$index}.product_id")) === 'new';
    $productVal = old("ingredients.{$index}.product_id", $ingredient['product_id'] ?? null);
    $productName = old("ingredients.{$index}.product_name", $ingredient['product_name'] ?? '');

    $selectedProduct = ! $isNew && $productVal && isset($products)
        ? $products->firstWhere('id', (int) $productVal)
        : null;
    $rowKbju = [
        'calories' => $ingredient['calories'] ?? $selectedProduct?->calories,
        'protein' => $ingredient['protein'] ?? $selectedProduct?->protein,
        'fat' => $ingredient['fat'] ?? $selectedProduct?->fat,
        'carbs' => $ingredient['carbs'] ?? $selectedProduct?->carbs,
    ];
@endphp

<div class="ingredient-row grid grid-cols-12 gap-3 items-start rounded-xl border border-gray-200 bg-gray-50/70 p-3 transition duration-300 md:p-4"
     data-calories="{{ $rowKbju['calories'] ?? '' }}"
     data-protein="{{ $rowKbju['protein'] ?? '' }}"
     data-fat="{{ $rowKbju['fat'] ?? '' }}"
     data-carbs="{{ $rowKbju['carbs'] ?? '' }}">
    <div class="col-span-12 md:col-span-5">
        <label class="flex h-5 items-center gap-1.5 text-xs font-medium text-gray-500 mb-1">
            <span class="ingredient-drag-handle hidden md:inline-flex h-5 w-5 shrink-0 cursor-grab select-none items-center justify-center rounded text-base leading-none text-gray-400 hover:bg-gray-200 hover:text-gray-600 active:cursor-grabbing"
                  draggable="true"
                  title="Перетащите, чтобы изменить порядок"
                  aria-hidden="true">⠿</span>
            <span>Продукт @if ($required)<span class="text-red-500">*</span>@endif</span>
        </label>
        <div class="relative">
            <input type="text"
                   name="ingredients[{{ $index }}][product_name]"
                   value="{{ $productName }}"
                   placeholder="Поиск: название, бренд или штрихкод..."
                   autocomplete="off"
                   {{ $required ? 'required' : '' }}
                   class="ingredient-product-search w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
            <input type="hidden"
                   name="ingredients[{{ $index }}][product_id]"
                   value="{{ $isNew ? 'new' : $productVal }}"
                   class="ingredient-product-id">
            <div class="ingredient-product-suggestions absolute left-0 right-0 top-full z-10 mt-1 hidden max-h-56 overflow-y-auto rounded-lg border border-gray-300 bg-white shadow-lg"></div>
        </div>
        @error("ingredients.{$index}.product_id")
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="col-span-6 md:col-span-2">
        <label class="flex h-5 items-center text-xs font-medium text-gray-500 mb-1">
            Кол-во @if ($required)<span class="text-red-500">*</span>@endif
        </label>
        <input type="number" step="0.01" min="0.01" name="ingredients[{{ $index }}][amount]"
               value="{{ old("ingredients.{$index}.amount", $ingredient['amount'] ?? null) }}"
               {{ $required ? 'required' : '' }}
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        @error("ingredients.{$index}.amount")
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="col-span-6 md:col-span-2">
        <label class="flex h-5 items-center text-xs font-medium text-gray-500 mb-1">Ед.</label>
        <select name="ingredients[{{ $index }}][unit]"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
            @foreach (['g' => 'г', 'ml' => 'мл', 'шт' => 'шт'] as $unitValue => $unitLabel)
                <option value="{{ $unitValue }}"
                    @selected(old("ingredients.{$index}.unit", $ingredient['unit'] ?? 'g') == $unitValue)>
                    {{ $unitLabel }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-span-12 md:col-span-3">
        <label class="hidden md:flex h-5 items-center text-xs font-medium text-gray-500 mb-1">Порядок</label>
        <div class="flex items-center gap-2 md:justify-end">
            <button type="button" data-move-ingredient="up"
                    title="Переместить выше"
                    aria-label="Переместить ингредиент выше"
                    class="inline-flex h-10 flex-1 items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-2 text-sm font-medium text-gray-600 shadow-sm transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 disabled:cursor-not-allowed disabled:border-gray-200 disabled:bg-gray-100 disabled:text-gray-300 disabled:shadow-none disabled:hover:border-gray-200 disabled:hover:bg-gray-100 disabled:hover:text-gray-300 md:h-9 md:w-9 md:flex-none md:px-0">
                <span aria-hidden="true">↑</span><span class="md:hidden">Выше</span>
            </button>
            <button type="button" data-move-ingredient="down"
                    title="Переместить ниже"
                    aria-label="Переместить ингредиент ниже"
                    class="inline-flex h-10 flex-1 items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-2 text-sm font-medium text-gray-600 shadow-sm transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 disabled:cursor-not-allowed disabled:border-gray-200 disabled:bg-gray-100 disabled:text-gray-300 disabled:shadow-none disabled:hover:border-gray-200 disabled:hover:bg-gray-100 disabled:hover:text-gray-300 md:h-9 md:w-9 md:flex-none md:px-0">
                <span aria-hidden="true">↓</span><span class="md:hidden">Ниже</span>
            </button>
            <button type="button" data-remove-ingredient
                    title="Удалить ингредиент"
                    aria-label="Удалить ингредиент"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-transparent text-xl leading-none text-gray-400 transition hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent disabled:hover:text-gray-400 md:h-9 md:w-9">
                &times;
            </button>
        </div>
    </div>

    <div class="col-span-12 new-product-fields {{ $isNew ? '' : 'hidden' }}">
        <div class="rounded-lg bg-white border border-gray-200 p-4 grid grid-cols-2 sm:grid-cols-3 gap-3">
            <div class="col-span-2 sm:col-span-1">
                <label class="block text-xs font-medium text-gray-500 mb-1">Название *</label>
                <input type="text" name="ingredients[{{ $index }}][new_name]"
                       value="{{ old("ingredients.{$index}.new_name", $ingredient['new_name'] ?? null) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                @error("ingredients.{$index}.new_name")
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="col-span-2 sm:col-span-2">
                <label class="block text-xs font-medium text-gray-500 mb-1">Бренд</label>
                <input type="text" name="ingredients[{{ $index }}][new_brand]"
                       value="{{ old("ingredients.{$index}.new_brand", $ingredient['new_brand'] ?? null) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Ккал/100г *</label>
                <input type="number" step="0.01" min="0" name="ingredients[{{ $index }}][new_calories]"
                       value="{{ old("ingredients.{$index}.new_calories", $ingredient['new_calories'] ?? null) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                @error("ingredients.{$index}.new_calories")
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Белки *</label>
                <input type="number" step="0.01" min="0" name="ingredients[{{ $index }}][new_protein]"
                       value="{{ old("ingredients.{$index}.new_protein", $ingredient['new_protein'] ?? null) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                @error("ingredients.{$index}.new_protein")
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Жиры *</label>
                <input type="number" step="0.01" min="0" name="ingredients[{{ $index }}][new_fat]"
                       value="{{ old("ingredients.{$index}.new_fat", $ingredient['new_fat'] ?? null) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                @error("ingredients.{$index}.new_fat")
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Углеводы *</label>
                <input type="number" step="0.01" min="0" name="ingredients[{{ $index }}][new_carbs]"
                       value="{{ old("ingredients.{$index}.new_carbs", $ingredient['new_carbs'] ?? null) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                @error("ingredients.{$index}.new_carbs")
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>
</div>
