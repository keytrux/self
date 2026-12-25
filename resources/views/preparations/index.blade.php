@extends('layouts.app')

@section('title', 'Приготовления')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">Приготовления</h1>
    </div>

    @if ($preparations->isEmpty())
        <div class="bg-white rounded-lg shadow p-6 text-center">
            <p class="text-gray-500 mb-4">Приготовлений пока нет. Откройте рецепт и создайте первое приготовление.</p>
            <a href="{{ route('recipes.index') }}"
               class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                К рецептам
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($preparations as $preparation)
                @php
                    $photo = $preparation->photos()->first();
                @endphp
                <div class="bg-white rounded-lg shadow p-4 flex flex-wrap items-center gap-4">
                    <a href="{{ route('preparations.show', $preparation) }}" class="shrink-0">
                        @if ($photo)
                            <img src="{{ $photo->url ?: asset('storage/' . $photo->path) }}"
                                 alt="{{ $preparation->recipe?->name }}"
                                 class="w-16 h-16 object-cover rounded">
                        @else
                            <div class="w-16 h-16 bg-gray-100 rounded flex items-center justify-center text-2xl text-gray-300">
                                🍲
                            </div>
                        @endif
                    </a>

                    <div class="flex-1 min-w-0">
                        <a href="{{ route('preparations.show', $preparation) }}"
                           class="font-semibold text-gray-900 hover:underline">
                            {{ $preparation->recipe?->name ?? 'Рецепт удалён' }}
                        </a>
                        <div class="text-sm text-gray-500">
                            Приготовление от {{ $preparation->prepared_at->format('d.m.Y') }}
                            · {{ number_format($preparation->total_weight, 0, '.', ' ') }} г
                        </div>
                    </div>

                    <div class="text-left sm:text-right text-sm">
                        <div class="font-semibold text-blue-700">
                            {{ number_format($preparation->caloriesPer100(), 1, '.', ' ') }} ккал / 100 г
                        </div>
                        <div class="text-gray-500">
                            {{ number_format($preparation->calories(), 0, '.', ' ') }} ккал всего
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $preparations->links() }}
        </div>
    @endif
@endsection
