@if ($recipes->isEmpty())
    <p class="text-gray-500">Рецептов пока нет. Добавьте первый!</p>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($recipes as $recipe)
            @php
                $last = $recipe->lastPreparation();
                $cover = $recipe->coverImage();
            @endphp
            <div class="bg-white rounded-lg shadow overflow-hidden flex flex-col">
                <a href="{{ route('recipes.show', $recipe) }}" class="block">
                    @if ($cover)
                        <img src="{{ $cover->url ?: asset('storage/' . $cover->path) }}" alt="{{ $recipe->name }}"
                             class="w-full h-40 object-contain">
                    @else
                        <div class="w-full h-40 bg-gray-100 flex items-center justify-center text-4xl text-gray-300">
                            🍽️
                        </div>
                    @endif
                </a>

                <div class="p-4 flex flex-col flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-semibold text-gray-900">
                            <a href="{{ route('recipes.show', $recipe) }}" class="hover:underline">{{ $recipe->name }}</a>
                        </h2>
                        @if (auth()->check() && $recipe->isFavoritedBy(auth()->user()))
                            <span class="text-yellow-500" title="В избранном">★</span>
                        @endif
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                        @auth
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-700">
                                {{ $recipe->isCooked() ? '✓ Приготовлено' : '📝 Хочу приготовить' }}
                            </span>
                        @endauth
                        @if ($recipe->category)
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-700">
                                {{ $recipe->category->name }}
                            </span>
                        @endif
                        @if ($recipe->isShared())
                            <span class="rounded-full bg-blue-50 px-2 py-0.5 text-blue-700">🌐 Публичный</span>
                        @endif
                    </div>

                    @auth
                        <div class="mt-auto pt-4 text-sm text-gray-500">
                            @if ($last)
                                <div class="flex justify-between">
                                    <span>Последнее приготовление: {{ $last->prepared_at->format('d.m.Y') }}</span>
                                    <span class="font-medium text-gray-700">
                                        {{ number_format($last->caloriesPer100(), 0, '.', ' ') }} ккал / 100 г
                                    </span>
                                </div>
                            @else
                                <span>Приготовлений ещё не было</span>
                            @endif
                        </div>
                    @endauth
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6">
        {{ $recipes->links() }}
    </div>
@endif
