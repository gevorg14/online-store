document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});

const checkout = document.querySelector('[data-checkout]');
if (checkout) {
  const money = new Intl.NumberFormat('en-IE', {style: 'currency', currency: 'EUR'});
  const updateDelivery = () => {
    const pickup = checkout.querySelector('[name="delivery"]:checked').value === 'PICKUP';
    const subtotal = Number(checkout.dataset.subtotal);
    const shipping = pickup || subtotal >= 75 ? 0 : 4.9;
    checkout.querySelector('[data-address]').hidden = pickup;
    checkout.querySelectorAll('[data-address] input').forEach(input => { input.required = !pickup; });
    checkout.querySelector('[data-shipping]').textContent = money.format(shipping);
    checkout.querySelector('[data-total]').textContent = money.format(subtotal + shipping);
  };
  checkout.querySelectorAll('[name="delivery"]').forEach(radio => radio.addEventListener('change', updateDelivery));
  updateDelivery();
  checkout.addEventListener('submit', () => {
    const button = checkout.querySelector('[data-place-order]');
    button.disabled = true;
    button.textContent = 'Placing order…';
  });
}
