@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h3 class="mb-1">Available Products</h3>
            <p class="text-muted mb-0">In-stock items for sale. Product details are read-only.</p>
        </div>
        <a href="{{ route('cashier.pos') }}" class="btn btn-primary">
            <i class="fa fa-cash-register me-1"></i> Open Point of Sale
        </a>
    </div>

    <form method="GET" action="{{ route('cashier.products.index') }}" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search products</label>
                <input id="q" name="q" type="search" class="form-control"
                       value="{{ $filters['q'] ?? '' }}" placeholder="Product name, SKU or barcode">
            </div>
            <div class="col-md-4">
                <label for="category_id" class="form-label">Category</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}"
                            {{ (string) ($filters['category_id'] ?? '') === (string) $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">Filter</button>
                <a href="{{ route('cashier.products.index') }}" class="btn btn-outline-secondary">Clear</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th class="text-end">Selling Price</th>
                        <th class="text-end">Available Stock</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td class="fw-semibold">{{ $product->name }}</td>
                            <td>{{ $product->sku ?: '—' }}</td>
                            <td>{{ optional($product->category)->name ?: 'Uncategorized' }}</td>
                            <td class="text-end">{{ format_currency($product->selling_price) }}</td>
                            <td class="text-end">{{ $product->stock }} {{ $product->unit }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No available products match your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">
            {{ $products->links() }}
        </div>
    </div>
</div>
@endsection
