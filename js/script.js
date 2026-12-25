// The order form calculates a preview. PHP calculates the saved total again.
const orderForm = document.getElementById('order-form');
if (orderForm) {
    const container = document.getElementById('order-lines');
    const template = document.getElementById('line-template');
    let nextIndex = container.querySelectorAll('.order-line').length;
    function updateTotal() {
        let totalCents = 0;
        container.querySelectorAll('.order-line').forEach(function (line) {
            const selected = line.querySelector('.line-product').selectedOptions[0];
            const price = selected ? Number(selected.dataset.price || 0) : 0;
            const quantity = Number(line.querySelector('.line-quantity').value || 0);
            totalCents += Math.round(price * 100) * quantity;
        });
        document.getElementById('order-total').textContent = (totalCents / 100).toFixed(2);
    }
    document.getElementById('add-line').addEventListener('click', function () {
        if (container.querySelectorAll('.order-line').length >= 100) return;
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
        updateTotal();
    });
    container.addEventListener('click', function (event) {
        if (!event.target.classList.contains('remove-line')) return;
        if (container.querySelectorAll('.order-line').length > 1) {
            event.target.closest('.order-line').remove();
            updateTotal();
        }
    });
    container.addEventListener('input', updateTotal);
    container.addEventListener('change', updateTotal);
    updateTotal();
}
