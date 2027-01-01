const form = document.querySelector('#purchase');
const filter = document.querySelector('#filter');
const lines = [...form.querySelectorAll('tbody tr')];
function refresh() {
    let count = 0, cents = 0;
    for (const row of lines) {
        const [qty, cost] = row.querySelectorAll('input');
        const selected = qty.value !== '';
        row.hidden = !selected && !row.textContent.toLowerCase().includes(filter.value.trim().toLowerCase());
        cost.required = selected;
        if (selected) {
            count++;
            cents += Number(qty.value) * Math.round(Number(cost.value) * 100);
        }
    }
    form.querySelector('output').textContent = count + ' 種規格 · NT$ ' + (cents/100).toLocaleString('zh-TW');
    form.querySelector('button').disabled = count === 0 || count > 200;
}
form.addEventListener('input', refresh);
form.addEventListener('submit', () => {
    for (const row of lines) {
        const [qty, cost] = row.querySelectorAll('input');
        if (!qty.value) qty.disabled = cost.disabled = true;
    }
});
window.addEventListener('pageshow', () => {
    for (const input of form.querySelectorAll('input')) input.disabled = false;
    refresh();
});
refresh();
