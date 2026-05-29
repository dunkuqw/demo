let i = 0;
const slides = document.querySelectorAll('.slide');
const prev = document.querySelector('.prev');
const next = document.querySelector('.next');

function show(n) {
    if (!slides.length) return;

    slides[i].classList.remove('active');
    i = (n + slides.length) % slides.length;
    slides[i].classList.add('active');
}

if (slides.length) {
    setInterval(() => show(i + 1), 3000);

    if (prev) prev.onclick = () => show(i - 1);
    if (next) next.onclick = () => show(i + 1);
}

const phone = document.querySelector('input[name="phone"]');

if (phone) {
    phone.addEventListener('input', () => {
        let d = phone.value.replace(/\D/g, '');

        if (d[0] === '7') d = '8' + d.slice(1);
        if (d[0] !== '8') d = '8' + d;
        d = d.slice(0, 11);

        let v = '8';

        if (d.length > 1) v += '(' + d.slice(1, 4);
        if (d.length >= 4) v += ')';
        if (d.length > 4) v += d.slice(4, 7);
        if (d.length > 7) v += '-' + d.slice(7, 9);
        if (d.length > 9) v += '-' + d.slice(9, 11);

        phone.value = d ? v : '';
    });
}