// Peningkatan kecil; semua halaman tetap berfungsi tanpa JavaScript.
document.documentElement.classList.add('js');

const tombolMenu = document.querySelector('.tombol-menu');
if (tombolMenu) {
    tombolMenu.hidden = false;
    tombolMenu.addEventListener('click', () => {
        const buka = document.getElementById('menu').classList.toggle('buka');
        tombolMenu.setAttribute('aria-expanded', String(buka));
    });
}

document.querySelector('[data-fokus]')?.focus();

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.konfirmasi && !window.confirm(form.dataset.konfirmasi)) {
        e.preventDefault();
    } else if ('sekali' in form.dataset) {
        // Cegah nomor ganda karena tombol diketuk dua kali.
        form.querySelector('button').disabled = true;
    }
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-sekali] button').forEach((t) => { t.disabled = false; });
});

const cetak = document.querySelector('[data-cetak]');
if (cetak) {
    cetak.hidden = false;
    cetak.addEventListener('click', () => window.print());
}

// Panggilan antrean dengan suara bawaan peramban; tidak ada layanan pihak ketiga.
const panggil = document.querySelector('[data-panggil]');
if (panggil && 'speechSynthesis' in window) {
    panggil.hidden = false;
    panggil.addEventListener('click', () => {
        const ucapan = new SpeechSynthesisUtterance(panggil.dataset.panggil);
        ucapan.lang = 'id-ID';
        ucapan.rate = 0.85;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(ucapan);
    });
}

// Papan antrean publik diperbarui tiap 30 detik tanpa mengganggu isian formulir.
const segar = document.querySelectorAll('[data-segar]');
if (segar.length) {
    setInterval(async () => {
        if (document.hidden) return;
        try {
            const res = await fetch('/', { credentials: 'same-origin' });
            if (!res.ok) return;
            const baru = new DOMParser().parseFromString(await res.text(), 'text/html');
            segar.forEach((el) => {
                const ganti = baru.querySelector(`[data-segar="${el.dataset.segar}"]`);
                if (ganti && ganti.innerHTML !== el.innerHTML) el.innerHTML = ganti.innerHTML;
            });
        } catch {
            // Jaringan putus: biarkan data terakhir, coba lagi nanti.
        }
    }, 30000);
}
