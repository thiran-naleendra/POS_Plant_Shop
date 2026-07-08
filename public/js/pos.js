(function () {
    const searchInput = document.querySelector('#productSearch');
    const results = document.querySelector('#productResults');
    const cartBody = document.querySelector('#posCartTable tbody');
    const hiddenInputs = document.querySelector('#cartHiddenInputs');
    const saleDiscount = document.querySelector('#saleDiscount');
    const saleTax = document.querySelector('#saleTax');
    const completeButton = document.querySelector('#completeSaleButton');
    const subtotalEl = document.querySelector('#posSubtotal');
    const discountEl = document.querySelector('#posDiscount');
    const taxEl = document.querySelector('#posTax');
    const grandTotalEl = document.querySelector('#posGrandTotal');
    const cart = new Map();
    let debounceTimer = null;

    function money(value) {
        return Number(value || 0).toFixed(2);
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function renderResults(products) {
        if (!products.length) {
            results.innerHTML = '<div class="text-secondary small">No matching products found.</div>';
            return;
        }

        results.innerHTML = products.map((product) => `
            <button type="button" class="pos-result-item" data-product='${JSON.stringify(product)}'>
                <span>
                    <strong>${escapeHtml(product.product_name)}</strong>
                    <small>${escapeHtml(product.product_code)}${product.barcode ? ' / ' + escapeHtml(product.barcode) : ''}</small>
                </span>
                <span class="text-end">
                    <strong>${money(product.selling_price)}</strong>
                    <small>${product.stock_quantity} ${product.unit}</small>
                </span>
            </button>
        `).join('');
    }

    function renderCart() {
        if (!cart.size) {
            cartBody.innerHTML = `
                <tr class="cart-empty-row">
                    <td colspan="6">
                        <div class="empty-state my-2">
                            <h2 class="h5 fw-semibold">Cart is empty</h2>
                            <p class="text-secondary mb-0">Search and add products to begin a sale.</p>
                        </div>
                    </td>
                </tr>
            `;
            hiddenInputs.innerHTML = '';
            completeButton.disabled = true;
            calculateTotals();
            return;
        }

        cartBody.innerHTML = Array.from(cart.values()).map((item) => {
            const lineTotal = Math.max((item.quantity * item.selling_price) - item.discount, 0);
            const stockClass = item.quantity > item.stock_quantity ? 'is-invalid' : '';

            return `
                <tr data-product-id="${item.id}">
                    <td>
                        <div class="fw-semibold">${escapeHtml(item.product_name)}</div>
                        <div class="text-secondary small">${escapeHtml(item.product_code)} / Stock: ${item.stock_quantity} ${escapeHtml(item.unit)}</div>
                    </td>
                    <td class="text-end">${money(item.selling_price)}</td>
                    <td>
                        <input type="number" min="1" max="${item.stock_quantity}" value="${item.quantity}" class="form-control form-control-sm text-end cart-quantity ${stockClass}">
                    </td>
                    <td>
                        <input type="number" min="0" step="0.01" value="${item.discount}" class="form-control form-control-sm text-end cart-discount">
                    </td>
                    <td class="text-end fw-semibold">${money(lineTotal)}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-outline-danger btn-sm remove-cart-item">Remove</button>
                    </td>
                </tr>
            `;
        }).join('');

        hiddenInputs.innerHTML = Array.from(cart.values()).map((item, index) => `
            <input type="hidden" name="items[${index}][product_id]" value="${item.id}">
            <input type="hidden" name="items[${index}][quantity]" value="${item.quantity}">
            <input type="hidden" name="items[${index}][discount]" value="${item.discount}">
        `).join('');

        completeButton.disabled = !cart.size || Array.from(cart.values()).some((item) => item.quantity > item.stock_quantity);
        calculateTotals();
    }

    function calculateTotals() {
        const subtotal = Array.from(cart.values()).reduce((sum, item) => {
            return sum + Math.max((item.quantity * item.selling_price) - item.discount, 0);
        }, 0);
        const discount = Math.min(Number(saleDiscount.value || 0), subtotal);
        if (saleTax.dataset.autoCalculated !== 'false') {
            const taxPercentage = Number(saleTax.dataset.taxPercentage || 0);
            saleTax.value = money(Math.max((subtotal - discount) * taxPercentage / 100, 0));
        }
        const tax = Math.max(Number(saleTax.value || 0), 0);
        const grandTotal = Math.max(subtotal - discount + tax, 0);

        subtotalEl.textContent = money(subtotal);
        discountEl.textContent = money(discount);
        taxEl.textContent = money(tax);
        grandTotalEl.textContent = money(grandTotal);
    }

    function addToCart(product) {
        const existing = cart.get(product.id);

        if (existing) {
            existing.quantity = Math.min(existing.quantity + 1, existing.stock_quantity);
        } else {
            cart.set(product.id, {
                id: product.id,
                product_name: product.product_name,
                product_code: product.product_code,
                selling_price: Number(product.selling_price),
                stock_quantity: Number(product.stock_quantity),
                unit: product.unit,
                quantity: 1,
                discount: 0,
            });
        }

        renderCart();
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const query = searchInput.value.trim();

        if (!query) {
            results.innerHTML = '';
            return;
        }

        debounceTimer = setTimeout(() => {
            fetch(`${searchInput.dataset.searchUrl}?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
            })
                .then((response) => response.json())
                .then(renderResults)
                .catch(() => {
                    results.innerHTML = '<div class="text-danger small">Product search failed.</div>';
                });
        }, 250);
    });

    results.addEventListener('click', (event) => {
        const button = event.target.closest('.pos-result-item');

        if (!button) {
            return;
        }

        const product = JSON.parse(button.dataset.product);

        if (Number(product.stock_quantity) <= 0) {
            return;
        }

        addToCart(product);
        searchInput.value = '';
        results.innerHTML = '';
        searchInput.focus();
    });

    cartBody.addEventListener('input', (event) => {
        const row = event.target.closest('tr[data-product-id]');

        if (!row) {
            return;
        }

        const item = cart.get(Number(row.dataset.productId));

        if (event.target.classList.contains('cart-quantity')) {
            item.quantity = Math.max(Number(event.target.value || 1), 1);
        }

        if (event.target.classList.contains('cart-discount')) {
            item.discount = Math.max(Number(event.target.value || 0), 0);
        }

        renderCart();
    });

    cartBody.addEventListener('click', (event) => {
        if (!event.target.classList.contains('remove-cart-item')) {
            return;
        }

        const row = event.target.closest('tr[data-product-id]');
        cart.delete(Number(row.dataset.productId));
        renderCart();
    });

    saleDiscount.addEventListener('input', calculateTotals);
    saleTax.addEventListener('input', () => {
        saleTax.dataset.autoCalculated = 'false';
        calculateTotals();
    });
})();
