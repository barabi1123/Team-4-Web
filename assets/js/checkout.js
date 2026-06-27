document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkout-form');
    if (!form) return;

    form.addEventListener('submit', (e) => {
        const name = form.querySelector('#shipping_name')?.value.trim();
        const phone = form.querySelector('#shipping_phone')?.value.trim().replace(/\s+/g, '');
        const address = form.querySelector('#shipping_address')?.value.trim();

        if (!name || !phone || !address) {
            e.preventDefault();
            showToast('Vui lòng điền đầy đủ thông tin giao hàng');
            return;
        }

        if (!/^(0|\+84)[0-9]{9,10}$/.test(phone)) {
            e.preventDefault();
            showToast('Số điện thoại không hợp lệ');
            form.querySelector('#shipping_phone')?.classList.add('form-input--error');
        }
    });
});
