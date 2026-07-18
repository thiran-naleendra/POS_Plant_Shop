@csrf

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <label for="category_id" class="form-label">Category</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Select Category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-6">
        <label for="product_name" class="form-label">Product Name</label>
        <input id="product_name" type="text" name="product_name" value="{{ old('product_name', $product->product_name) }}" class="form-control @error('product_name') is-invalid @enderror" required autofocus>
        @error('product_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-6">
        <label for="product_code" class="form-label">Product Code</label>
        <input id="product_code" type="text" name="product_code" value="{{ old('product_code', $product->product_code) }}" class="form-control @error('product_code') is-invalid @enderror" placeholder="Auto-generated when empty">
        <div class="form-text">Leave empty to generate the next category code, such as FLW-0001.</div>
        @error('product_code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-6">
        <label for="barcode" class="form-label">Barcode</label>
        <input id="barcode" type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="form-control @error('barcode') is-invalid @enderror" placeholder="Auto-generated when empty">
        <div class="form-text">Leave empty to generate a unique barcode automatically.</div>
        @error('barcode')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <label for="cost_price" class="form-label">Cost Price</label>
        <input id="cost_price" type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price ?? 0) }}" class="form-control @error('cost_price') is-invalid @enderror" required>
        @error('cost_price')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <label for="selling_price" class="form-label">Selling Price</label>
        <input id="selling_price" type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price', $product->selling_price ?? 0) }}" class="form-control @error('selling_price') is-invalid @enderror" required>
        @error('selling_price')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <label for="stock_quantity" class="form-label">Stock Quantity</label>
        <input id="stock_quantity" type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}" class="form-control @error('stock_quantity') is-invalid @enderror" required>
        @error('stock_quantity')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <label for="reorder_level" class="form-label">Reorder Level</label>
        <input id="reorder_level" type="number" min="0" name="reorder_level" value="{{ old('reorder_level', $product->reorder_level ?? 0) }}" class="form-control @error('reorder_level') is-invalid @enderror" required>
        @error('reorder_level')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6 col-xl-4">
        <label for="unit" class="form-label">Unit</label>
        <input id="unit" type="text" name="unit" value="{{ old('unit', $product->unit ?? 'pcs') }}" class="form-control @error('unit') is-invalid @enderror" required>
        @error('unit')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-md-6 col-xl-4">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="1" @selected((string) old('status', (int) $product->status) === '1')>Active</option>
            <option value="0" @selected((string) old('status', (int) $product->status) === '0')>Inactive</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-xl-4">
        <label for="image" class="form-label">Product Image</label>
        <input id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp" class="form-control @error('image') is-invalid @enderror">
        @if ($product->image)
            <div class="mt-2">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($product->image) }}" alt="{{ $product->product_name }}" class="product-thumb">
            </div>
        @endif
        @error('image')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex flex-column flex-sm-row gap-2 justify-content-end mt-4">
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-success">{{ $submitLabel }}</button>
</div>
