@php $nutritionMode = $nutritionMode ?? 'recipe'; @endphp

<div class="mt-6 rounded-lg border border-blue-100 bg-blue-50 p-4"
     data-nutrition-preview data-nutrition-mode="{{ $nutritionMode }}">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h2 class="text-sm font-semibold text-gray-700">
            {{ $nutritionMode === 'preparation' ? 'КБЖУ приготовления' : 'КБЖУ рецепта (по ингредиентам)' }}
        </h2>
        <span class="text-xs text-gray-500">
            {{ $nutritionMode === 'preparation'
                ? 'Пересчитывается автоматически при изменении ингредиентов и веса'
                : 'Пересчитывается автоматически при изменении ингредиентов' }}
        </span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
        <div>
            <div class="text-xl font-bold text-blue-700" data-kbju-total="calories">—</div>
            <div class="text-xs text-gray-500 mt-1">ккал</div>
        </div>
        <div>
            <div class="text-xl font-bold text-green-700" data-kbju-total="protein">—</div>
            <div class="text-xs text-gray-500 mt-1">белки</div>
        </div>
        <div>
            <div class="text-xl font-bold text-amber-700" data-kbju-total="fat">—</div>
            <div class="text-xs text-gray-500 mt-1">жиры</div>
        </div>
        <div>
            <div class="text-xl font-bold text-purple-700" data-kbju-total="carbs">—</div>
            <div class="text-xs text-gray-500 mt-1">углеводы</div>
        </div>
    </div>

    @if ($nutritionMode === 'preparation')
        <div class="mt-4 border-t border-blue-100 pt-3">
            <div class="text-xs font-semibold text-gray-500 uppercase mb-2 text-center">На 100 г</div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div>
                    <div class="text-xl font-bold text-blue-700" data-kbju-per100="calories">—</div>
                    <div class="text-xs text-gray-500 mt-1">ккал</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-green-700" data-kbju-per100="protein">—</div>
                    <div class="text-xs text-gray-500 mt-1">белки</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-amber-700" data-kbju-per100="fat">—</div>
                    <div class="text-xs text-gray-500 mt-1">жиры</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-purple-700" data-kbju-per100="carbs">—</div>
                    <div class="text-xs text-gray-500 mt-1">углеводы</div>
                </div>
            </div>
        </div>
    @endif
</div>
