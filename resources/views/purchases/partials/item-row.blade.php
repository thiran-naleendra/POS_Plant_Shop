<tr>
    <td>
        <select name="items[{{ $index }}][product_id]" class="form-select item-product @error('items.'.$index.'.product_id') is-invalid @enderror" required>
            <option value="">Select Product</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}" @selected((string) ($item['product_id'] ?? '') === (string) $product->id)>
                    {{ $product->product_name }} - {{ $product->product_code }}
                </option>
            @endforeach
        </select>
        @error('items.'.$index.'.product_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </td>
    <td>
        <input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="form-control text-end item-quantity @error('items.'.$index.'.quantity') is-invalid @enderror" required>
        @error('items.'.$index.'.quantity')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </td>
    <td>
        <input type="number" step="0.01" min="0" name="items[{{ $index }}][cost_price]" value="{{ $item['cost_price'] ?? '' }}" class="form-control text-end item-cost-price @error('items.'.$index.'.cost_price') is-invalid @enderror" required>
        @error('items.'.$index.'.cost_price')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </td>
    <td class="text-end fw-semibold item-total">0.00</td>
    <td class="text-end">
        <button type="button" class="btn btn-outline-danger btn-sm remove-purchase-item">Remove</button>
    </td>
</tr>
