@extends('layouts.app')

@section('title', 'Мои рецепты')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">Мои рецепты</h1>
        <a href="{{ route('recipes.create') }}"
           class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
            + Добавить рецепт
        </a>
    </div>

    <form method="GET" action="{{ route('recipes.index') }}" class="mb-4" id="recipes-search-form"
          data-search-form data-results-target="#recipes-results">
        <div class="relative">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Поиск по названию..."
                   id="recipes-search"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2 pr-16 focus:border-blue-500 focus:ring-blue-500"
                   data-search-input autocomplete="off">
            <button type="button" data-search-clear aria-label="Очистить поиск"
                    class="absolute right-9 top-1.5 rounded-lg px-2 py-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 {{ request('search') ? '' : 'hidden' }}">×</button>
            <span class="absolute right-3 top-2.5 text-gray-400">🔍</span>
        </div>
        @foreach (request()->except(['search', 'page']) as $key => $value)
            @if (is_array($value))
                @foreach ($value as $v)
                    <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                @endforeach
            @else
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endif
        @endforeach
    </form>

    <div class="mb-3 flex flex-wrap items-center gap-2">
        <a href="{{ route('recipes.index', array_merge(request()->except(['status', 'page']), ['status' => 'all'])) }}"
           class="rounded-full px-3 py-1 text-sm {{ $activeStatus === 'all' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
            Все ({{ $totalCount }})
        </a>

        @auth
            <a href="{{ route('recipes.index', array_merge(request()->except(['status', 'page']), ['status' => 'to_cook'])) }}"
               class="rounded-full px-3 py-1 text-sm {{ $activeStatus === 'to_cook' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                📝 Хочу приготовить ({{ $totalCount - $cookedCount }})
            </a>

            <a href="{{ route('recipes.index', array_merge(request()->except(['status', 'page']), ['status' => 'cooked'])) }}"
               class="rounded-full px-3 py-1 text-sm {{ $activeStatus === 'cooked' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                ✓ Приготовлено ({{ $cookedCount }})
            </a>
        @endauth

        @if (auth()->check())
            <a href="{{ route('recipes.index', array_merge(request()->except(['favorites', 'page']), ['favorites' => $favoritesOnly ? 0 : 1])) }}"
               class="rounded-full px-3 py-1 text-sm {{ $favoritesOnly ? 'bg-yellow-100 text-yellow-800 border border-yellow-300' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                ★ Избранное
            </a>
        @endif
    </div>

    @if (auth()->user()?->is_admin)
        <div class="mb-5 flex flex-wrap items-center gap-2">
            <span class="text-sm text-gray-500">Доступ:</span>
            @foreach (['all' => 'Все', 'public' => 'Публичные', 'private' => 'Непубличные'] as $value => $label)
                <a href="{{ route('recipes.index', array_merge(request()->except(['visibility', 'page']), ['visibility' => $value])) }}"
                   class="rounded-full px-3 py-1 text-sm {{ $visibility === $value ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
        <span class="text-sm text-gray-500">Сортировка:</span>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('recipes.index', array_merge(request()->except(['sort', 'page']), ['sort' => 'date'])) }}"
               class="rounded-full px-3 py-1 text-sm {{ $sort === 'date' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                По дате
            </a>
            <a href="{{ route('recipes.index', array_merge(request()->except(['sort', 'page']), ['sort' => 'name'])) }}"
               class="rounded-full px-3 py-1 text-sm {{ $sort === 'name' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                По названию
            </a>
        </div>
    </div>

    @if ($categories->isNotEmpty())
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('recipes.index', array_merge(request()->except(['category', 'page']), ['category' => ''])) }}"
               class="rounded-full px-3 py-1 text-sm {{ $categoryId === null ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                Все категории
            </a>
            @foreach ($categories as $category)
                <a href="{{ route('recipes.index', array_merge(request()->except(['category', 'page']), ['category' => $category->id])) }}"
                   class="rounded-full px-3 py-1 text-sm {{ $categoryId === $category->id ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
    @endif

    <div id="recipes-results" data-search-results>
        @include('recipes._results')
    </div>
@endsection