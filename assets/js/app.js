document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-step]');
    if (!btn) return;
    const input = btn.parentElement.querySelector('input');
    if (input.value === '') input.value = btn.closest('[data-stok]')?.dataset.stok ?? 0;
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

// Baris yang tersaring disembunyikan lewat style.display supaya paginasi()
// tetap bisa memakai atribut hidden untuk halaman.
function saringOpname(form) {
    const kategori = form.querySelector('[data-opname-kategori]')?.value ?? '';
    const kata = (document.querySelector('[data-opname-cari]')?.value ?? '').trim().toLowerCase();
    form.querySelectorAll('[data-opname-baris]').forEach((tr) => {
        const cocok = (!kategori || tr.dataset.kategori === kategori) && tr.cells[0].textContent.toLowerCase().includes(kata);
        tr.style.display = cocok ? '' : 'none';
    });
    const wadah = form.querySelector('[data-paginasi]');
    if (wadah) paginasi(wadah, 1);
    hitungOpname(form);
}

function hitungOpname(form) {
    let sesuai = 0, selisih = 0, belum = 0, terverifikasi = 0, tampil = 0;

    form.querySelectorAll('[data-opname-baris]').forEach((tr) => {
        const cocok = tr.style.display !== 'none';

        const ket = tr.querySelector('[data-opname-ket]');
        if (!cocok) {
            if (ket) ket.required = false;
            return;
        }
        tampil++;

        const input = tr.querySelector('[data-opname-fisik]');
        const nilai = (input?.value ?? '').trim();
        const stok = Number(tr.dataset.stok) || 0;
        const sel = tr.querySelector('[data-opname-selisih]');
        const badge = tr.querySelector('[data-opname-status]');
        sel.classList.remove('text-danger', 'text-primary', 'text-warning', 'muted');

        if (nilai === '' || !/^\d+$/.test(nilai)) {
            belum++;
            sel.textContent = '—';
            sel.classList.add('muted');
            badge.textContent = 'Belum';
            badge.className = 'status status_belum';
            if (ket) ket.required = false;
            return;
        }

        const beda = Number(nilai) - stok;
        terverifikasi++;
        if (beda === 0) {
            sesuai++;
            sel.textContent = '0';
            badge.textContent = 'Sesuai';
            badge.className = 'status status_available';
            if (ket) ket.required = false;
        } else {
            selisih++;
            sel.textContent = (beda > 0 ? '+' : '') + beda;
            sel.classList.add(beda > 0 ? 'text-primary' : 'text-danger');
            badge.textContent = 'Selisih';
            badge.className = 'status status_low';
            if (ket) ket.required = true;
        }
    });

    const isi = (nama, nilai) => {
        const el = form.querySelector('[data-opname-' + nama + ']');
        if (el) el.textContent = nilai;
    };
    isi('sesuai', sesuai);
    isi('selisih', selisih);
    isi('belum', belum);
    isi('progress', terverifikasi + ' / ' + tampil + ' terverifikasi');
}

document.querySelectorAll('[data-opname]').forEach((form) => {
    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-opname-fisik], [data-opname-ket]')) hitungOpname(form);
    });
    form.addEventListener('change', (e) => {
        if (e.target.matches('[data-opname-kategori]')) saringOpname(form);
    });
    document.querySelector('[data-opname-cari]')?.addEventListener('input', () => saringOpname(form));
    // Catatan wajib yang kosong di halaman lain: pindah ke halamannya dulu
    // supaya browser bisa menunjukkan isian yang belum diisi.
    form.addEventListener('invalid', (e) => {
        const tr = e.target.closest('tr');
        const wadah = tr?.closest('[data-paginasi]');
        if (!tr?.hidden || !wadah || form.querySelector(':invalid') !== e.target) return;
        const urutan = [...wadah.querySelectorAll('[data-opname-baris]')].filter((el) => el.style.display !== 'none').indexOf(tr);
        paginasi(wadah, Math.floor(urutan / Number(wadah.dataset.paginasi)) + 1);
        setTimeout(() => e.target.reportValidity());
    }, true);
    form.addEventListener('submit', (e) => {
        if (!confirm('Simpan penyesuaian? Stok sistem akan diubah sesuai stok fisik.')) e.preventDefault();
    });
    hitungOpname(form);
});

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
    // Maksimal 5 tombol (1 … h-1 h h+1 … akhir) supaya muat di layar HP.
    const nomor = [1, halaman - 1, halaman, halaman + 1, total]
        .filter((n, i, a) => n >= 1 && n <= total && a.indexOf(n) === i)
        .sort((a, b) => a - b);
    nav.innerHTML = nomor.map((n, i) => {
        const aktif = n === halaman;
        const celah = i && n - nomor[i - 1] > 1 ? '<span class="muted" aria-hidden="true">…</span>' : '';
        return `${celah}<button class="btn btn--icon${aktif ? ' btn--primary' : ''}" type="button" data-ke="${n}"${aktif ? ' aria-current="page"' : ''}>${n}</button>`;
    }).join('');
}

document.querySelectorAll('[data-paginasi]').forEach((w) => paginasi(w));

// Panel berhalaman di samping formulir: hanya panelnya yang diambil ulang
// supaya isian formulir yang belum disimpan tidak hilang.
document.addEventListener('click', async (e) => {
    const a = e.target.closest('[data-potongan] nav a');
    if (!a) return;
    e.preventDefault();
    const url = new URL(a.href);
    url.searchParams.set('potongan', 1);
    try {
        const res = await fetch(url);
        if (!res.ok) throw new Error(res.status);
        a.closest('[data-potongan]').outerHTML = await res.text();
    } catch {
        location.href = a.href;
    }
});

// Riwayat Opname: klik baris SO untuk membuka/menutup rincian produknya.
document.addEventListener('click', (e) => {
    const tr = e.target.closest('.opname-ringkas');
    if (!tr) return;
    const tombol = tr.querySelector('.opname-buka');
    const buka = tombol.getAttribute('aria-expanded') !== 'true';
    tombol.setAttribute('aria-expanded', buka);
    tr.classList.toggle('terbuka', buka);
    document.getElementById(tombol.getAttribute('aria-controls')).hidden = !buka;
});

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

// Grafik Dashboard: CSP melarang atribut style inline, jadi tinggi batang diatur di sini.
document.querySelectorAll('[data-tinggi]').forEach((el) => {
    el.style.height = el.dataset.tinggi + '%';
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

const dialogHapus = document.getElementById('dialog-hapus');
let formHapus = null;
document.addEventListener('submit', (e) => {
    const form = e.target.closest('.form-hapus');
    if (!form || !dialogHapus) return;
    e.preventDefault();
    formHapus = form;
    dialogHapus.querySelector('[data-dialog-nama]').textContent = form.dataset.nama;
    dialogHapus.returnValue = '';
    dialogHapus.showModal();
});
dialogHapus?.addEventListener('close', () => {
    if (dialogHapus.returnValue === 'hapus') formHapus.submit();
});

const dialogGambar = document.getElementById('dialog-gambar');
if (dialogGambar) {
    const foto = dialogGambar.querySelector('[data-gambar-foto]');
    document.addEventListener('click', (e) => {
        const img = e.target.closest('[data-perbesar]')?.querySelector('img');
        if (!img) return;
        foto.src = img.src;
        foto.alt = img.alt;
        dialogGambar.querySelector('[data-gambar-nama]').textContent = img.alt;
        dialogGambar.showModal();
    });
    dialogGambar.addEventListener('click', (e) => {
        if (e.target === dialogGambar) dialogGambar.close();
    });
}

const dialogReset = document.getElementById('dialog-reset');
if (dialogReset) {
    const formEmail = dialogReset.querySelector('[data-reset-email]');
    const formKode = dialogReset.querySelector('[data-reset-kode]');
    const csrf = formEmail.querySelector('input[name="csrf_token"]')?.value ?? '';
    const tujuan = formKode.querySelector('[data-reset-tujuan]');
    const pesanEmail = document.createElement('p');
    const pesanKode = document.createElement('p');
    pesanEmail.className = 'alert';
    pesanEmail.hidden = true;
    pesanKode.className = 'alert';
    pesanKode.hidden = true;
    formEmail.querySelector('h2').after(pesanEmail);
    formKode.querySelector('h2').after(pesanKode);

    const kirimUlang = formKode.querySelector('button.link');
    const tombolVerifikasi = formKode.querySelector('button[value="verifikasi"]');
    let cooldown = 0;
    let timer = null;

    const tampilPesan = (el, teks, ok) => {
        el.textContent = teks;
        el.hidden = false;
        el.classList.toggle('alert--ok', ok);
    };
    const mulaiCooldown = () => {
        cooldown = 60;
        kirimUlang.disabled = true;
        clearInterval(timer);
        timer = setInterval(() => {
            kirimUlang.textContent = `Kirim ulang (${cooldown--}s)`;
            if (cooldown < 0) {
                clearInterval(timer);
                kirimUlang.textContent = 'Kirim ulang';
                kirimUlang.disabled = false;
            }
        }, 1000);
        kirimUlang.textContent = `Kirim ulang (${cooldown--}s)`;
    };
    // Satu permintaan: kirim ulang memakai alamat yang sama, jadi hanya field
    // email yang dikirim (diisi dari tujuan).
    const kirimKode = async (kirimBaru) => {
        const data = new FormData();
        data.set('csrf_token', csrf);
        if (kirimBaru) {
            data.set('ulang', '1');
            data.set('email', tujuan.textContent);
        } else {
            data.set('email', formEmail.email.value);
        }
        const res = await fetch('proses_lupa_password.php', { method: 'POST', body: data });
        const json = await res.json().catch(() => ({ ok: false, message: 'Respons server tidak valid.' }));
        tampilPesan(pesanEmail, json.message, json.ok);
        if (json.ok) mulaiCooldown();
        return json;
    };

    const langkahKode = (kode) => {
        formEmail.hidden = kode;
        formKode.hidden = !kode;
        pesanEmail.hidden = true;
        pesanKode.hidden = true;
        (kode ? formKode : formEmail).querySelector('input').focus();
    };
    document.getElementById('buka-reset').addEventListener('click', () => {
        formEmail.reset();
        formKode.reset();
        tujuan.textContent = '';
        dialogReset.showModal();
        langkahKode(false);
    });

    formEmail.addEventListener('submit', async (e) => {
        if (e.submitter?.value !== 'kirim') return;
        e.preventDefault();
        formEmail.querySelector('button[value="kirim"]').disabled = true;
        try {
            const json = await kirimKode(false);
            if (json.ok) {
                tujuan.textContent = formEmail.email.value;
                langkahKode(true);
            }
        } finally {
            formEmail.querySelector('button[value="kirim"]').disabled = false;
        }
    });

    kirimUlang.addEventListener('click', () => !kirimUlang.disabled && kirimKode(true));

    formKode.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = new FormData(formKode);
        data.set('csrf_token', csrf);
        tombolVerifikasi.disabled = true;
        try {
            const res = await fetch('verifikasi_kode.php', { method: 'POST', body: data });
            const json = await res.json().catch(() => ({ ok: false, message: 'Respons server tidak valid.' }));
            tampilPesan(pesanKode, json.message, json.ok);
            if (json.ok && json.redirect) location.href = json.redirect;
        } finally {
            tombolVerifikasi.disabled = false;
        }
    });

    dialogReset.querySelector('[data-reset-kembali]').addEventListener('click', () => langkahKode(false));
}

// Foto produk: perkecil di perangkat sebelum diunggah supaya foto kamera HP
// (3-8 MB) tetap lolos batas 2 MB dan hemat kuota. Foto yang sudah kecil
// (<=1000px dan <=200 KB) dibiarkan apa adanya tanpa kompresi ulang.
const SISI_MAKS = 1000;
const AMBANG_KECIL = 200 * 1024;
const BATAS_UNGGAH = 2 * 1024 * 1024;

const muatGambar = (url) => new Promise((resolve, reject) => {
    const img = new Image();
    img.onload = () => resolve(img);
    img.onerror = () => reject(new Error('gambar tidak terbaca'));
    img.src = url;
});

const keBlob = (kanvas, jenis) => new Promise((resolve) => kanvas.toBlob(resolve, jenis, 0.85));

async function perkecilFoto(file) {
    const url = URL.createObjectURL(file);
    try {
        const img = await muatGambar(url);
        const lebar = img.naturalWidth;
        const tinggi = img.naturalHeight;
        if (lebar <= SISI_MAKS && tinggi <= SISI_MAKS && file.size <= AMBANG_KECIL) return file;

        const skala = Math.min(1, SISI_MAKS / Math.max(lebar, tinggi));
        const kanvas = document.createElement('canvas');
        kanvas.width = Math.round(lebar * skala);
        kanvas.height = Math.round(tinggi * skala);
        kanvas.getContext('2d').drawImage(img, 0, 0, kanvas.width, kanvas.height);

        const blob = (await keBlob(kanvas, 'image/webp')) || (await keBlob(kanvas, 'image/jpeg'));
        if (!blob) return file;
        const ekstensi = { 'image/webp': '.webp', 'image/png': '.png' }[blob.type] ?? '.jpg';
        return new File([blob], file.name.replace(/\.[^.]+$/, '') + ekstensi, { type: blob.type });
    } finally {
        URL.revokeObjectURL(url);
    }
}

document.querySelectorAll('.drop input[type="file"]').forEach((input) => {
    const drop = input.closest('.drop');
    const img = drop.querySelector('[data-preview]');
    const info = drop.querySelector('[data-info-file]');
    let versi = 0;
    let menunggu = false;
    let proses = Promise.resolve();

    const tampil = (file) => {
        if (img.dataset.url) URL.revokeObjectURL(img.dataset.url);
        if (file) {
            img.dataset.url = URL.createObjectURL(file);
            img.src = img.dataset.url;
        }
        img.hidden = !file;
        drop.querySelector('[data-ikon-unggah]').hidden = !img.hidden;
        info.textContent = file ? file.name : 'Klik untuk memilih foto';
    };

    input.addEventListener('change', () => {
        const asli = input.files[0];
        if (!asli) {
            tampil(null);
            return;
        }
        const v = ++versi;
        menunggu = true;
        info.textContent = 'Menyiapkan foto...';
        proses = perkecilFoto(asli).then((hasil) => {
            if (v !== versi) return;
            if (hasil !== asli) {
                try {
                    const data = new DataTransfer();
                    data.items.add(hasil);
                    input.files = data.files;
                } catch {
                    // Peramban lama: biarkan berkas asli, server yang mengompres.
                }
            }
            const file = input.files[0];
            // Batas 2 MB diperiksa setelah resize, bukan saat memilih berkas.
            if (file.size > BATAS_UNGGAH) {
                input.value = '';
                tampil(null);
                info.textContent = 'Foto masih lebih dari 2 MB, pilih foto lain.';
                return;
            }
            tampil(file);
            info.textContent = file.name + ' · ' + Math.round(file.size / 1024) + ' KB';
        }).catch(() => {
            if (v !== versi) return;
            input.value = '';
            tampil(null);
            info.textContent = 'Foto tidak dapat dibaca, pilih foto lain.';
        }).finally(() => {
            if (v === versi) menunggu = false;
        });
    });

    // Klik Simpan saat resize belum selesai: tunda kirim sampai selesai.
    input.form?.addEventListener('submit', (e) => {
        if (!menunggu) return;
        e.preventDefault();
        proses.then(() => {
            if (input.files[0] && input.files[0].size <= BATAS_UNGGAH) input.form.submit();
        });
    });
});

// Hamburger menu
const navToggle = document.getElementById('nav-toggle-btn');
navToggle?.addEventListener('click', () => {
    const terbuka = navToggle.closest('.sidebar').classList.toggle('nav-open');
    navToggle.setAttribute('aria-expanded', terbuka);
});

// Filter laporan langsung diterapkan saat pilihan berubah; rentang tanggal
// menunggu tombol ✓ supaya halaman tidak dimuat ulang dua kali.
document.querySelectorAll('[data-kirim-otomatis]').forEach((form) => {
    form.addEventListener('change', (e) => {
        if (e.target.type !== 'date') form.submit();
    });
});

// Tombol Cetak laporan: tabel penuh (`semua=1`) diambil lalu ditukar sementara
// dengan tabel berhalaman, dan dikembalikan setelah dialog cetak ditutup.
// Tanpa JS tautan tetap membuka semua baris untuk dicetak manual.
document.querySelector('[data-cetak]')?.addEventListener('click', async (e) => {
    e.preventDefault();
    const tombol = e.currentTarget;
    const url = new URL(tombol.href);
    url.searchParams.set('potongan', 1);
    try {
        const res = await fetch(url);
        if (!res.ok) throw new Error(res.status);
        const wadah = document.createElement('div');
        wadah.innerHTML = await res.text();
        const penuh = wadah.firstElementChild;
        const berhalaman = document.querySelector('[data-potongan]');
        berhalaman.replaceWith(penuh);
        window.addEventListener('afterprint', () => penuh.replaceWith(berhalaman), { once: true });
        window.print();
    } catch {
        location.href = tombol.href;
    }
});

// Katalog: halaman berikutnya dimuat saat penanda di bawah grid mendekati
// layar. Tanpa JavaScript, tombol "Muat lebih banyak" tetap jadi tautan biasa.
const penanda = document.querySelector('[data-muat-lagi]');
if (penanda) {
    const grid = document.querySelector('[data-katalog]');
    const tombol = penanda.querySelector('a');
    const total = Number(penanda.dataset.total);
    const url = new URL(penanda.dataset.muatLagi, location.href);
    let memuat = false;

    const muat = async () => {
        if (memuat) return;
        memuat = true;
        tombol.textContent = 'Memuat...';
        try {
            const res = await fetch(url);
            if (!res.ok) throw new Error(res.status);
            grid.insertAdjacentHTML('beforeend', await res.text());
            const berikut = Number(url.searchParams.get('page')) + 1;
            if (berikut > total) {
                pengamat.disconnect();
                penanda.innerHTML = '<p class="muted small">Semua barang sudah ditampilkan.</p>';
                return;
            }
            url.searchParams.set('page', berikut);
            tombol.textContent = 'Muat lebih banyak';
            // Amati ulang: di layar tinggi penanda bisa masih terlihat setelah kartu ditambahkan.
            pengamat.unobserve(penanda);
            pengamat.observe(penanda);
        } catch {
            tombol.textContent = 'Gagal memuat, coba lagi';
        } finally {
            memuat = false;
        }
    };

    const pengamat = new IntersectionObserver(([entri]) => entri.isIntersecting && muat(), { rootMargin: '600px' });
    pengamat.observe(penanda);
    tombol.addEventListener('click', (e) => {
        e.preventDefault();
        muat();
    });
}
