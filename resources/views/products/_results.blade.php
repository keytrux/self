@if ($products->isEmpty())
    <p class="text-gray-500">Продуктов пока нет. Добавьте первый!</p>
@else
    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-[720px] divide-y divide-gray-200 whitespace-nowrap">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Название</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Бренд</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Ккал / 100 г</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Б</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Ж</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">У</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Штрихкод</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($products as $product)
                    <tr class="hover:bg-gray-50 {{ $product->is_active ? '' : 'opacity-60' }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('products.show', $product) }}" class="text-blue-600 hover:underline">
                                {{ $product->name }}
                            </a>
                            @if ($product->is_public)
                                <span class="ml-1 rounded bg-blue-50 px-1.5 py-0.5 text-xs text-blue-700">🌐</span>
                            @endif
                            @if (! $product->is_active)
                                <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-xs text-red-600">архив</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $product->brand ?: '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($product->calories, 1, '.', ' ') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($product->protein, 1, '.', ' ') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($product->fat, 1, '.', ' ') }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($product->carbs, 1, '.', ' ') }}</td>
                        <td class="px-4 py-3 text-right text-gray-500">{{ $product->barcode ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $products->links() }}
    </div>
@endif
