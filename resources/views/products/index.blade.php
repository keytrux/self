@extends('layouts.app')

@section('title', 'Продукты')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">Продукты</h1>
        <a href="{{ route('products.create') }}"
           class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
            + Добавить продукт
        </a>
    </div>

    <form method="GET" action="{{ route('products.index') }}" class="mb-6" id="products-search-form"
          data-search-form data-results-target="#products-results">
        <div class="relative">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Поиск по названию, бренду или штрихкоду..."
                   id="products-search"
                   class="w-full rounded-lg border border-gray-300 px-4 py-2 pr-48 focus:border-blue-500 focus:ring-blue-500"
                   data-search-input autocomplete="off">
            <button type="button" data-search-clear aria-label="Очистить поиск"
                    class="absolute right-36 top-1.5 rounded-lg px-2 py-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 {{ request('search') ? '' : 'hidden' }}">×</button>
            <button type="button" id="scan-barcode-button"
                    class="absolute right-2 top-1.5 rounded-lg bg-gray-100 px-3 py-1 text-sm text-gray-700 hover:bg-gray-200">
                📷 Сканировать
            </button>
        </div>
        @if (auth()->user()?->is_admin)
            <input type="hidden" name="filter" value="{{ $activeFilter }}">
        @endif
    </form>

    @if (auth()->user()?->is_admin)
        <div class="mb-5 flex flex-wrap items-center gap-2">
            @foreach (['all' => 'Все', 'public' => 'Публичные', 'private' => 'Непубличные', 'archived' => 'Архивные'] as $value => $label)
                <a href="{{ route('products.index', array_merge(request()->except(['filter', 'page', 'include_archived']), ['filter' => $value])) }}"
                   class="rounded-full px-3 py-1 text-sm {{ $activeFilter === $value ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    @endif

    <div id="products-results" data-search-results>
        @include('products._results')
    </div>
@endsection