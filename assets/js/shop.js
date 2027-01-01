const slides = document.querySelectorAll('.slide');
const next = document.querySelector('#next');
if (next) {
    const rotate = () => slides.forEach(slide => slide.hidden = !slide.hidden);
    let timer;
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
        timer = setInterval(rotate, 6500);
    }
    next.onclick = () => {
        clearInterval(timer);
        rotate();
    };
}
document.querySelectorAll('.thumb').forEach(button => {
    button.onclick = () => document.querySelector('#photo').src = button.querySelector('img').src;
});
const variant = document.querySelector('#variant');
if (variant) {
    const qty = document.querySelector('#qty');
    function update() {
        const {price, stock} = variant.selectedOptions[0].dataset;
        document.querySelector('#price').textContent = price;
        document.querySelector('#stock').textContent = +stock ? '可售 ' + stock + ' 件' : '此規格已售完';
        qty.max = stock;
        qty.disabled = !+stock;
        document.querySelectorAll('.buy').forEach(button => button.disabled = !+stock);
        qty.value = Math.min(+stock, Math.max(1, Math.floor(Number(qty.value))));
    }
    variant.onchange = qty.onchange = update;
    update();
}
