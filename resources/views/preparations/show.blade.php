@extends('layouts.app')

@section('title', $preparation->recipe->name . ' — приготовление')

@section('content')
    <div class="mb-6">
        <a href="{{ route('recipes.show', $preparation->recipe) }}" class="text-blue-600 hover:underline">← К рецепту</a>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold mt-2">{{ $preparation->recipe->name }}</h1>
            <p class="text-gray-600">Приготовление от {{ $preparation->prepared_at->format('d.m.Y') }}</p>
        </div>
        <div class="flex items-center gap-3">
            @if ($preparation->isOwnedBy(auth()->user()))
                <a href="{{ route('preparations.edit', $preparation) }}" class="text-blue-600 hover:underline">✏️ Редактировать</a>
                <form method="POST" action="{{ route('preparations.destroy', $preparation) }}" onsubmit="return confirm('Удалить это приготовление?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-600 hover:underline">🗑 Удалить</button>
                </form>
            @endif
        </div>
    </div>
    </div>

    <div class="bg-white rounded-lg shadow p-5 mb-6">
        <h2 class="text-sm font-semibold text-gray-500 mb-3">Ингредиенты</h2>
        <div class="overflow-x-auto">
        <table class="min-w-[560px] divide-y divide-gray-100 whitespace-nowrap">
            <thead>
                <tr class="text-left text-xs text-gray-400 uppercase">
                    <th class="py-2">Продукт</th>
                    <th class="py-2 text-right">Кол-во</th>
                    <th class="py-2 text-right">Ккал</th>
                    <th class="py-2 text-right">Б</th>
                    <th class="py-2 text-right">Ж</th>
                    <th class="py-2 text-right">У</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($preparation->ingredients as $ingredient)
                    <tr>
                        <td class="py-2">
                            <a href="{{ route('products.show', $ingredient->product) }}" class="text-blue-600 hover:underline">
                                {{ $ingredient->product->name }}
                            </a>
                        </td>
                        <td class="py-2 text-right text-gray-600">{{ number_format($ingredient->amount, 0, '.', ' ') }} {{ $ingredient->unit }}</td>
                        <td class="py-2 text-right">{{ number_format($ingredient->calories(), 0, '.', ' ') }}</td>
                        <td class="py-2 text-right">{{ number_format($ingredient->protein(), 1, '.', ' ') }}</td>
                        <td class="py-2 text-right">{{ number_format($ingredient->fat(), 1, '.', ' ') }}</td>
                        <td class="py-2 text-right">{{ number_format($ingredient->carbs(), 1, '.', ' ') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow p-5">
            <h2 class="text-sm font-semibold text-gray-500 mb-3">Вес готового блюда</h2>
            <p class="text-2xl font-bold">{{ number_format($preparation->total_weight, 0, '.', ' ') }} г</p>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <h2 class="text-sm font-semibold text-gray-500 mb-3">ИТОГО</h2>
            <div class="grid grid-cols-4 gap-2 text-center">
                <div>
                    <div class="text-xl font-bold text-blue-700">{{ number_format($preparation->calories(), 0, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">ккал</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-green-700">{{ number_format($preparation->protein(), 1, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">белки</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-amber-700">{{ number_format($preparation->fat(), 1, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">жиры</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-purple-700">{{ number_format($preparation->carbs(), 1, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">углеводы</div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <h2 class="text-sm font-semibold text-gray-500 mb-3">НА 100 Г</h2>
            <div class="grid grid-cols-4 gap-2 text-center">
                <div>
                    <div class="text-xl font-bold text-blue-700">{{ number_format($preparation->caloriesPer100(), 1, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">ккал</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-green-700">{{ number_format($preparation->proteinPer100(), 1, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">белки</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-amber-700">{{ number_format($preparation->fatPer100(), 1, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">жиры</div>
                </div>
                <div>
                    <div class="text-xl font-bold text-purple-700">{{ number_format($preparation->carbsPer100(), 1, '.', ' ') }}</div>
                    <div class="text-xs text-gray-500 mt-1">углеводы</div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <h2 class="text-sm font-semibold text-gray-500 mb-3">Рассчитать порцию</h2>
            <div class="flex items-center gap-2 mb-3">
                <input type="number" id="portion-weight" step="0.01" min="0" placeholder="Вес порции, г"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                <button type="button" id="portion-calculate"
                        class="whitespace-nowrap rounded-lg bg-gray-900 px-4 py-2 text-white hover:bg-gray-700">Рассчитать</button>
            </div>
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <span class="text-xs text-gray-500">Быстрый выбор:</span>
                @foreach ([50, 100, 150, 200] as $preset)
                    <button type="button" data-portion-preset="{{ $preset }}"
                            class="rounded-full border border-gray-300 bg-white px-3 py-1 text-xs text-gray-700 hover:bg-gray-50">
                        {{ $preset }} г
                    </button>
                @endforeach
            </div>
            <div id="portion-result" class="hidden text-sm">
                <div class="grid grid-cols-4 gap-2 text-center">
                    <div>
                        <div id="portion-calories" class="font-bold text-blue-700"></div>
                        <div class="text-xs text-gray-500 mt-1">ккал</div>
                    </div>
                    <div>
                        <div id="portion-protein" class="font-bold text-green-700"></div>
                        <div class="text-xs text-gray-500 mt-1">белки</div>
                    </div>
                    <div>
                        <div id="portion-fat" class="font-bold text-amber-700"></div>
                        <div class="text-xs text-gray-500 mt-1">жиры</div>
                    </div>
                    <div>
                        <div id="portion-carbs" class="font-bold text-purple-700"></div>
                        <div class="text-xs text-gray-500 mt-1">углеводы</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($preparation->notes)
        <div class="bg-white rounded-lg shadow p-5">
            <h2 class="text-sm font-semibold text-gray-500 mb-2">Заметка</h2>
            <p class="text-gray-800 whitespace-pre-line">{{ $preparation->notes }}</p>
        </div>
    @endif

    @if ($preparation->photos()->isNotEmpty())
        <div class="bg-white rounded-lg shadow p-5 mt-6">
            <h2 class="text-sm font-semibold text-gray-500 mb-3">Фото результата</h2>
            <div class="carousel relative overflow-hidden rounded-lg" data-carousel>
                <div class="flex transition-transform duration-300" data-carousel-track>
                    @foreach ($preparation->photos() as $photo)
                        <div class="w-full shrink-0" data-carousel-slide>
                            <img src="{{ asset('storage/' . $photo->path) }}" alt="{{ $preparation->recipe->name }}"
                                 class="w-full h-64 sm:h-96 object-contain">
                        </div>
                    @endforeach
                </div>
                @if ($preparation->photos()->count() > 1)
                    <button type="button" data-carousel-prev
                            class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-white/80 p-2 text-gray-700 shadow hover:bg-white">
                        ‹
                    </button>
                    <button type="button" data-carousel-next
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-white/80 p-2 text-gray-700 shadow hover:bg-white">
                        ›
                    </button>
                    <div class="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-1.5" data-carousel-dots>
                        @foreach ($preparation->photos() as $i => $photo)
                            <button type="button" data-carousel-dot="{{ $i }}"
                                    class="h-2 w-2 rounded-full bg-white/60 {{ $i === 0 ? 'bg-white' : '' }}"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($preparation->links()->isNotEmpty())
        <div class="bg-white rounded-lg shadow p-5 mt-6">
            <h2 class="text-sm font-semibold text-gray-500 mb-2">Ссылки</h2>
            <ul class="space-y-1">
                @foreach ($preparation->links() as $link)
                    <li>
                        <a href="{{ $link->url }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                            🔗 {{ $link->url }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($preparation->videos()->isNotEmpty())
        <div class="bg-white rounded-lg shadow p-5 mt-6">
            <h2 class="text-sm font-semibold text-gray-500 mb-2">Видео</h2>
            <ul class="space-y-1">
                @foreach ($preparation->videos() as $video)
                    <li>
                        <a href="{{ $video->url }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                            🎬 {{ $video->url }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <script>
        const per100 = {
            calories: {{ $preparation->caloriesPer100() }},
            protein: {{ $preparation->proteinPer100() }},
            fat: {{ $preparation->fatPer100() }},
            carbs: {{ $preparation->carbsPer100() }},
        };
        const PORTION_STORAGE_KEY = 'kbju.portionWeight';
        const portionWeightInput = document.getElementById('portion-weight');
        const portionResult = document.getElementById('portion-result');

        function calculatePortion() {
            if (!portionWeightInput || !portionResult) {
                return;
            }

            const weight = parseFloat(String(portionWeightInput.value).replace(',', '.'));

            if (!weight || weight <= 0) {
                portionResult.classList.add('hidden');
                return;
            }

            document.getElementById('portion-calories').textContent = (per100.calories * weight / 100).toFixed(1);
            document.getElementById('portion-protein').textContent = (per100.protein * weight / 100).toFixed(1);
            document.getElementById('portion-fat').textContent = (per100.fat * weight / 100).toFixed(1);
            document.getElementById('portion-carbs').textContent = (per100.carbs * weight / 100).toFixed(1);
            portionResult.classList.remove('hidden');

            try {
                localStorage.setItem(PORTION_STORAGE_KEY, String(weight));
            } catch (e) {
                // localStorage may be unavailable
            }
        }

        if (portionWeightInput) {
            portionWeightInput.addEventListener('input', calculatePortion);

            document.getElementById('portion-calculate')?.addEventListener('click', calculatePortion);

            document.querySelectorAll('[data-portion-preset]').forEach((button) => {
                button.addEventListener('click', () => {
                    portionWeightInput.value = button.dataset.portionPreset;
                    calculatePortion();
                    portionWeightInput.focus();
                });
            });

            try {
                const savedWeight = localStorage.getItem(PORTION_STORAGE_KEY);
                if (savedWeight && !portionWeightInput.value) {
                    portionWeightInput.value = savedWeight;
                    calculatePortion();
                }
            } catch (e) {
                // localStorage may be unavailable
            }
        }
    </script>
@endsection
