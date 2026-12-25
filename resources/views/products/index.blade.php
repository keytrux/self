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
        @if (request('include_archived'))
            <input type="hidden" name="include_archived" value="1">
        @endif
    </form>

    <label class="mb-4 inline-flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
        <input type="checkbox" name="include_archived" value="1"
               {{ request('include_archived') ? 'checked' : '' }}
               onchange="window.location = '{{ route('products.index') }}' + (this.checked ? '?include_archived=1' : '')">
        Показывать архивные продукты
    </label>

    <div id="products-results" data-search-results>
        @include('products._results')
    </div>
@endsection