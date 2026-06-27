async function addToCart(productId, quantity = 1) {
    try {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);

        const res = await fetch(window.BASE_URL + '/api/cart-add.php', {
            method: 'POST',
            body: formData,
        });
        const data = await res.json();

        if (data.success) {
            updateCartBadge(data.cart_count);
            showToast(data.message || 'Đã thêm vào giỏ hàng');
        } else {
            showToast(data.message || 'Có lỗi xảy ra');
        }
    } catch {
        showToast('Không thể kết nối máy chủ');
    }
}

async function updateCartQuantity(productId, quantity) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);

    const res = await fetch(window.BASE_URL + '/api/cart-update.php', {
        method: 'POST',
        body: formData,
    });
    return res.json();
}

async function removeFromCart(productId) {
    const formData = new FormData();
    formData.append('product_id', productId);

    const res = await fetch(window.BASE_URL + '/api/cart-remove.php', {
        method: 'POST',
        body: formData,
    });
    return res.json();
}

document.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('cart-table');
    if (!table) return;

    table.addEventListener('click', async (e) => {
        const row = e.target.closest('tr[data-product-id]');
        if (!row) return;

        const productId = row.dataset.productId;
        const input = row.querySelector('.cart-qty-input');
        let qty = parseInt(input.value) || 1;
        const max = parseInt(input.max) || 99;

        if (e.target.classList.contains('cart-qty-minus')) {
            qty = Math.max(1, qty - 1);
            input.value = qty;
            await handleUpdate(row, productId, qty);
        } else if (e.target.classList.contains('cart-qty-plus')) {
            qty = Math.min(max, qty + 1);
            input.value = qty;
            await handleUpdate(row, productId, qty);
        } else if (e.target.classList.contains('cart-remove')) {
            const data = await removeFromCart(productId);
            if (data.success) {
                row.remove();
                updateCartBadge(data.cart_count);
                updateCartTotals(data.cart_total);
                if (!table.querySelector('tbody tr')) {
                    location.reload();
                }
            }
        }
    });

    table.addEventListener('change', async (e) => {
        if (!e.target.classList.contains('cart-qty-input')) return;
        const row = e.target.closest('tr[data-product-id]');
        const productId = row.dataset.productId;
        let qty = parseInt(e.target.value) || 1;
        const max = parseInt(e.target.max) || 99;
        qty = Math.max(1, Math.min(max, qty));
        e.target.value = qty;
        await handleUpdate(row, productId, qty);
    });
});

async function handleUpdate(row, productId, qty) {
    const data = await updateCartQuantity(productId, qty);
    if (data.success) {
        updateCartBadge(data.cart_count);
        updateCartTotals(data.cart_total);
        const priceText = row.querySelector('.item-price')?.textContent || '0';
        const price = parseInt(priceText.replace(/\D/g, '')) || 0;
        const totalEl = row.querySelector('.item-total');
        if (totalEl) totalEl.textContent = formatPrice(price * qty);
    } else {
        showToast(data.message || 'Có lỗi xảy ra');
    }
}

function updateCartTotals(total) {
    const subtotal = document.getElementById('cart-subtotal');
    const cartTotal = document.getElementById('cart-total');
    const formatted = formatPrice(total);
    if (subtotal) subtotal.textContent = formatted;
    if (cartTotal) cartTotal.textContent = formatted;
}
