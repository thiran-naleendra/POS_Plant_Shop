@extends('layouts.app')

@section('title', 'Settings')
@section('page-title', 'Settings')

@section('content')
    <div class="content-panel">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Settings</h1>
            <p class="text-secondary mb-0">Configure shop details, invoice prefixes, tax, and receipt footer text.</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                Please check the highlighted settings fields.
            </div>
        @endif

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <label for="shop_name" class="form-label">Shop Name</label>
                    <input id="shop_name" type="text" name="shop_name" value="{{ old('shop_name', $settings->shop_name) }}" class="form-control @error('shop_name') is-invalid @enderror" required>
                    @error('shop_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-lg-6">
                    <label for="shop_phone" class="form-label">Shop Phone</label>
                    <input id="shop_phone" type="text" name="shop_phone" value="{{ old('shop_phone', $settings->shop_phone) }}" class="form-control @error('shop_phone') is-invalid @enderror">
                    @error('shop_phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="shop_address" class="form-label">Shop Address</label>
                    <textarea id="shop_address" name="shop_address" rows="3" class="form-control @error('shop_address') is-invalid @enderror">{{ old('shop_address', $settings->shop_address) }}</textarea>
                    @error('shop_address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="invoice_prefix" class="form-label">Invoice Prefix</label>
                    <input id="invoice_prefix" type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $settings->invoice_prefix) }}" class="form-control @error('invoice_prefix') is-invalid @enderror" required>
                    @error('invoice_prefix')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="product_code_prefix" class="form-label">Product Code Prefix</label>
                    <input id="product_code_prefix" type="text" name="product_code_prefix" value="{{ old('product_code_prefix', $settings->product_code_prefix) }}" class="form-control @error('product_code_prefix') is-invalid @enderror" required>
                    @error('product_code_prefix')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label for="tax_percentage" class="form-label">Tax Percentage</label>
                    <input id="tax_percentage" type="number" step="0.01" min="0" max="100" name="tax_percentage" value="{{ old('tax_percentage', $settings->tax_percentage ?? 0) }}" class="form-control @error('tax_percentage') is-invalid @enderror" required>
                    @error('tax_percentage')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="receipt_footer_note" class="form-label">Receipt Footer Note</label>
                    <textarea id="receipt_footer_note" name="receipt_footer_note" rows="3" class="form-control @error('receipt_footer_note') is-invalid @enderror">{{ old('receipt_footer_note', $settings->receipt_footer_note) }}</textarea>
                    @error('receipt_footer_note')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-success">Save Settings</button>
            </div>
        </form>
    </div>
@endsection
