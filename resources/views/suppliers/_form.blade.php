@csrf

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <label for="supplier_name" class="form-label">Supplier Name</label>
        <input id="supplier_name" type="text" name="supplier_name" value="{{ old('supplier_name', $supplier->supplier_name) }}" class="form-control @error('supplier_name') is-invalid @enderror" required autofocus>
        @error('supplier_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-6">
        <label for="contact_no" class="form-label">Contact No</label>
        <input id="contact_no" type="text" name="contact_no" value="{{ old('contact_no', $supplier->contact_no) }}" class="form-control @error('contact_no') is-invalid @enderror">
        @error('contact_no')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-6">
        <label for="email" class="form-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $supplier->email) }}" class="form-control @error('email') is-invalid @enderror">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12 col-lg-6">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="1" @selected((string) old('status', (int) $supplier->status) === '1')>Active</option>
            <option value="0" @selected((string) old('status', (int) $supplier->status) === '0')>Inactive</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="address" class="form-label">Address</label>
        <textarea id="address" name="address" rows="4" class="form-control @error('address') is-invalid @enderror">{{ old('address', $supplier->address) }}</textarea>
        @error('address')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex flex-column flex-sm-row gap-2 justify-content-end mt-4">
    <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-success">{{ $submitLabel }}</button>
</div>
