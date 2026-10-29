document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-step]');
    if (!btn) return;
    const input = btn.parentElement.querySelector('input');
    btn.dataset.step === '+' ? input.stepUp() : input.stepDown();
    input.dispatchEvent(new Event('input', { bubbles: true }));
});


function hitungMutasi(table) {
    const keluar = table.dataset.mutasi === 'keluar';
    const rows = table.querySelectorAll('tbody tr');
    let unit = 0;
    rows.forEach((tr, i) => {
        // Baris produk memuat input hidden id_produk[] lebih dulu; jumlah selalu
        // diambil dari kolom kuantitas, bukan input pertama di baris.
        const jumlahInput = tr.querySelector('input[name="jumlah[]"]');
        const jumlah = Number(jumlahInput?.value) || 0;
        const stok = Number(tr.dataset.stok) || 0;
        const hasil = keluar ? stok - jumlah : stok + jumlah;
        const out = tr.querySelector('[data-hasil]');
        out.textContent = hasil;
        if (keluar) out.classList.toggle('text-danger', hasil <= 0);
        const selisih = tr.querySelector('[data-selisih]');
        if (selisih) selisih.textContent = (keluar ? '-' : '+') + jumlah;
        tr.cells[0].textContent = i + 1;
        unit += jumlah;
    });
    const ringkasan = document.querySelector('[data-ringkasan]');
    if (ringkasan) ringkasan.textContent = rows.length + ' produk · ' + unit + ' unit';
}

function paginasi(wadah, halaman = 1) {
    const per = Number(wadah.dataset.paginasi);
    const semua = [...(wadah.querySelector('tbody') ?? wadah).children];
    // Baris "tidak ada hasil" bukan data; jangan ikut dihitung.
    const barisKosong = semua.filter((el) => el.hasAttribute('data-baris-kosong'));
    const cocok = semua.filter((el) => !el.hasAttribute('data-baris-kosong') && el.style.display !== 'none');
    const total = Math.max(1, Math.ceil(cocok.length / per));
    halaman = Math.min(Math.max(1, halaman), total);
    wadah.dataset.halaman = halaman;
    semua.forEach((el) => (el.hidden = true));
    barisKosong.forEach((el) => (el.hidden = cocok.length > 0));
    cocok.slice((halaman - 1) * per, halaman * per).forEach((el) => (el.hidden = false));

    const info = wadah.parentElement.querySelector('[data-info-halaman]');
    if (info) {
        const label = info.dataset.infoHalaman;
        const awal = cocok.length ? (halaman - 1) * per + 1 : 0;
        const akhir = Math.min(halaman * per, cocok.length);
        info.textContent = cocok.length
            ? `Menampilkan ${awal}–${akhir} dari ${cocok.length} ${label}`
            : `0 ${label}`;
    }

    let nav = wadah.parentElement.querySelector('[data-nav-halaman]');
    if (!nav) {
        nav = document.createElement('nav');
        nav.className = 'row';
        nav.setAttribute('aria-label', 'Halaman');
        nav.dataset.navHalaman = '';
        wadah.after(nav);
    }
    nav.onclick = (e) => {
        const btn = e.target.closest('[data-ke]');
        if (btn) paginasi(wadah, Number(btn.dataset.ke));
    };
    nav.hidden = total <= 1;
    nav.innerHTML = Array.from({ length: total }, (_, i) => {
        const aktif = i + 1 === halaman;
        return `<button class="btn btn--icon${aktif ? ' btn--primary' : ''}" type="button" data-ke="${i + 1}"${aktif ? ' aria-current="page"' : ''}>${i + 1}</button>`;
    }).join('');
}

document.querySelectorAll('[data-paginasi]').forEach((w) => paginasi(w));

document.addEventListener('input', (e) => {
    const table = e.target.closest('table[data-mutasi]');
    if (table) hitungMutasi(table);
});

document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-hapus-baris]');
    if (!btn) return;
    const table = btn.closest('table');
    btn.closest('tr').remove();
    hitungMutasi(table);
    const wadah = table.closest('[data-paginasi]');
    if (wadah) paginasi(wadah, Number(wadah.dataset.halaman));
});

const searchInput = document.getElementById('search-input');
const gridCari = document.querySelector('[data-grid-cari]');
searchInput?.addEventListener('input', () => {
    const keyword = searchInput.value.toLowerCase();

    // Tabel formulir admin (barang masuk/keluar, produk).
    document.querySelectorAll('.scroll tbody tr').forEach((el) => {
        el.style.display = el.textContent.toLowerCase().includes(keyword) ? '' : 'none';
    });
    document.querySelectorAll('.scroll[data-paginasi]').forEach((w) => paginasi(w, 1));

    if (!gridCari) return;

    // Cek Harga: saring kartu, perbarui "N hasil" dan keadaan kosong.
    let tampil = 0;
    gridCari.querySelectorAll(':scope > article').forEach((el) => {
        const cocok = el.textContent.toLowerCase().includes(keyword);
        el.style.display = cocok ? '' : 'none';
        if (cocok) tampil++;
    });

    const jumlah = document.querySelector('[data-jumlah-hasil]');
    if (jumlah) jumlah.textContent = tampil + ' hasil';
    const kosong = document.querySelector('#empty-state, [data-kosong-cari]');
    if (kosong) kosong.hidden = tampil > 0;
});

searchInput?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && searchInput.form?.method === 'post') e.preventDefault();
});

// Tombol ✕ Cek Harga: kosongkan pencarian + URL tanpa memuat ulang.
// Tanpa JavaScript tautan href tetap bekerja sebagai cadangan.
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-hapus-cari]');
    if (!btn || !searchInput) return;
    e.preventDefault();
    searchInput.value = '';
    searchInput.dispatchEvent(new Event('input', { bubbles: true }));
    const url = new URL(location.href);
    url.searchParams.delete('q');
    history.replaceState(null, '', url);
});

document.addEventListener('submit', (e) => {
    const form = e.target.closest('.form-hapus');
    if (form && !confirm('Yakin ingin menghapus "' + form.dataset.nama + '"?')) e.preventDefault();
});

document.querySelectorAll('.drop input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
        const drop = input.closest('.drop');
        const img = drop.querySelector('[data-preview]');
        const file = input.files[0];
        const terlaluBesar = file && file.size > 2 * 1024 * 1024;
        if (terlaluBesar) input.value = '';
        img.hidden = !file || terlaluBesar;
        if (!img.hidden) img.src = URL.createObjectURL(file);
        drop.querySelector('[data-ikon-unggah]').hidden = !img.hidden;
        drop.querySelector('[data-info-file]').textContent = !file ? 'Klik untuk memilih foto'
            : terlaluBesar ? 'Ukuran foto lebih dari 2 MB, pilih foto lain.' : file.name;
    });
});

// Hamburger menu
const navToggle = document.getElementById('nav-toggle-btn');
navToggle?.addEventListener('click', () => {
    const terbuka = navToggle.closest('.sidebar').classList.toggle('nav-open');
    navToggle.setAttribute('aria-expanded', terbuka);
});
