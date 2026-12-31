'use strict';

/* ========== 1. ALAT BANTU ========== */
const API = 'backend/api/';                       // lokasi file PHP
const $ = (id) => document.getElementById(id);    // ambil elemen dari HTML
const rupiah = (angka) => 'Rp ' + Number(angka).toLocaleString('id-ID');

// Tanggal hari ini menurut jam komputer, format YYYY-MM-DD
function hariIni() {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 10);
}

// Menampilkan notifikasi selama 4 detik
let waktuPesan;
function pesan(teks, sukses = true) {
  const kotak = $('pesan-notifikasi');
  kotak.textContent = teks;
  kotak.className = 'alert ' + (sukses ? 'sukses' : 'gagal');
  kotak.hidden = false;
  clearTimeout(waktuPesan);
  waktuPesan = setTimeout(() => (kotak.hidden = true), 4000);
}

// Membuat elemen HTML. textContent aman dari penyisipan kode (XSS)
function buat(tag, teks = '') {
  const el = document.createElement(tag);
  el.textContent = teks;
  return el;
}

function tombol(teks, saatDiklik) {
  const el = buat('button', teks);
  el.type = 'button';
  el.className = 'btn';
  el.addEventListener('click', saatDiklik);
  return el;
}

/* ========== 2. PENGHUBUNG KE BACKEND ========== */
// Semua komunikasi dengan PHP lewat fungsi ini
async function api(file, metode = 'GET', data) {
  const opsi = { method: metode };
  if (data) {
    opsi.headers = { 'Content-Type': 'application/json' };
    opsi.body = JSON.stringify(data);
  }
  const balasan = await fetch(API + file, opsi);
  const hasil = await balasan.json().catch(() => null);

  if (!hasil || !hasil.sukses) {
    if (balasan.status === 401) tampilLogin();    // belum/tidak lagi login
    throw new Error(hasil ? hasil.pesan : 'Server tidak membalas dengan benar.');
  }
  return hasil;
}

// Menjalankan tugas; kalau gagal, pesannya ditampilkan
async function jalankan(tugas) {
  try {
    await tugas();
  } catch (e) {
    pesan(e.message, false);
  }
}

// Saat formulir dikirim: cegah reload dan cegah klik dua kali
function saatKirim(idForm, tugas) {
  $(idForm).addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = $(idForm).querySelector('[type="submit"]');
    btn.disabled = true;
    await jalankan(tugas);
    btn.disabled = false;
  });
}

/* ========== 3. LOGIN, DAFTAR, KELUAR (auth.php) ========== */
function pilihTab(daftar) {
  $('form-masuk').hidden = daftar;
  $('form-daftar').hidden = !daftar;
  $('tab-masuk').classList.toggle('active', !daftar);
  $('tab-daftar').classList.toggle('active', daftar);
}

function tampilLogin() {
  $('section-auth').hidden = false;
  $('app-utama').hidden = true;
  $('auth-status').hidden = true;
}

async function cekSesi() {
  const { data } = await api('auth.php?aksi=sesi');
  if (!data.user) return tampilLogin();

  $('nama-pengguna').textContent = data.user.nama;
  $('section-auth').hidden = true;
  $('app-utama').hidden = false;
  $('auth-status').hidden = false;

  await muatKategori();
  await Promise.all([muatTransaksi(), muatAnggaran(), muatRekap(), muatTarget()]);
}

$('tab-masuk').addEventListener('click', () => pilihTab(false));
$('tab-daftar').addEventListener('click', () => pilihTab(true));

saatKirim('form-masuk', async () => {
  await api('auth.php?aksi=masuk', 'POST', {
    email: $('masuk-email').value,
    password: $('masuk-password').value
  });
  $('form-masuk').reset();
  await cekSesi();
});

saatKirim('form-daftar', async () => {
  const hasil = await api('auth.php?aksi=daftar', 'POST', {
    nama: $('daftar-nama').value,
    email: $('daftar-email').value,
    password: $('daftar-password').value
  });
  pesan(hasil.pesan);
  $('form-daftar').reset();
  pilihTab(false);
  await cekSesi();
});

$('btn-keluar').addEventListener('click', () => jalankan(async () => {
  await api('auth.php?aksi=keluar', 'POST', {});
  location.reload();
}));

/* ========== 4. KATEGORI (kategori.php) ========== */
let kategori = {};   // { pemasukan: [...], pengeluaran: [...] }

async function muatKategori() {
  kategori = (await api('kategori.php')).data;
  isiKategori();
}

// Pilihan kategori mengikuti jenis transaksi
function isiKategori() {
  const daftar = kategori[$('jenis').value] || [];
  $('kategori').replaceChildren(...daftar.map((nama) => new Option(nama, nama)));
}

$('jenis').addEventListener('change', isiKategori);

/* ========== 5. TRANSAKSI: CRUD ========== */
// READ (read.php)
async function muatTransaksi() {
  const filter = new URLSearchParams({
    jenis: $('filter-jenis').value,
    bulan: $('filter-bulan').value,
  });
  const { data } = await api('read.php?' + filter);

  $('sisa-saldo').textContent = rupiah(data.ringkasan.saldo);
  $('total-pemasukan').textContent = rupiah(data.ringkasan.total_pemasukan);
  $('total-pengeluaran').textContent = rupiah(data.ringkasan.total_pengeluaran);
  $('jatah-harian').textContent = rupiah(data.ringkasan.jatah_harian);

  const baris = data.transaksi.map((t) => {
    const tr = buat('tr');
    const aksi = buat('td');
    aksi.append(tombol('Ubah', () => isiForm(t)), tombol('Hapus', () => hapusTransaksi(t)));
    tr.append(buat('td', t.tanggal), buat('td', t.keterangan), buat('td', t.kategori),
      buat('td', t.jenis), buat('td', rupiah(t.nominal)), aksi);
    return tr;
  });

  if (baris.length === 0) {
    const tr = buat('tr');
    const td = buat('td', 'Belum ada transaksi.');
    td.colSpan = 6;
    tr.append(td);
    baris.push(tr);
  }
  $('tabel-transaksi').replaceChildren(...baris);
}

// Memindahkan data ke formulir untuk diubah
function isiForm(t) {
  $('transaksi-id').value = t.id;
  $('keterangan').value = t.keterangan;
  $('nominal').value = t.nominal;
  $('jenis').value = t.jenis;
  $('tanggal').value = t.tanggal;
  isiKategori();
  $('kategori').value = t.kategori;
  $('form-transaksi').scrollIntoView({ behavior: 'smooth' });
}

function kosongkanForm() {
  $('form-transaksi').reset();
  $('transaksi-id').value = '';
  $('tanggal').value = hariIni();
  isiKategori();
}

// Perbarui semua angka setelah data berubah
const segarkan = () => Promise.all([muatTransaksi(), muatAnggaran(), muatRekap()]);

// CREATE (create.php) dan UPDATE (update.php)
saatKirim('form-transaksi', async () => {
  const id = $('transaksi-id').value;       // kosong = data baru
  const data = {
    id: Number(id),
    keterangan: $('keterangan').value,
    nominal: Number($('nominal').value),
    jenis: $('jenis').value,
    tanggal: $('tanggal').value,
    kategori: $('kategori').value
  };
  const hasil = await api(id ? 'update.php' : 'create.php', id ? 'PUT' : 'POST', data);
  pesan(hasil.pesan);
  kosongkanForm();
  await segarkan();
});

// DELETE (delete.php)
function hapusTransaksi(t) {
  if (!confirm('Hapus transaksi "' + t.keterangan + '"?')) return;
  jalankan(async () => {
    pesan((await api('delete.php', 'DELETE', { id: t.id })).pesan);
    kosongkanForm();
    await segarkan();
  });
}

/* ========== 6. FILTER DAN CSV (ekspor.php) ========== */
$('filter-jenis').addEventListener('change', () => jalankan(muatTransaksi));
$('filter-bulan').addEventListener('change', () => {
  document.querySelector('a[href*="ekspor.php"]').href =
    API + 'ekspor.php?bulan=' + $('filter-bulan').value;
  jalankan(muatTransaksi);
});

/* ========== 7. ANGGARAN (anggaran.php) ========== */
const bulanDipilih = () => $('anggaran-bulan').value || hariIni().slice(0, 7);

async function muatAnggaran() {
  const bulan = bulanDipilih();
  const { data } = await api('anggaran.php?bulan=' + bulan);
  $('anggaran-batas').value = data.batas || '';

  if (data.status === 'belum_diatur') {
    $('info-anggaran').replaceChildren(buat('div', 'Anggaran bulan ini belum diatur.'));
    return;
  }
  $('info-anggaran').replaceChildren(
    buat('div', 'Batas: ' + rupiah(data.batas)),
    buat('div', 'Terpakai: ' + rupiah(data.terpakai) + ' (' + data.persen + '%)'),
    buat('div', 'Sisa: ' + rupiah(data.sisa)),
    buat('div', 'Status: ' + data.status),
    tombol('Hapus Anggaran', () => {
      if (!confirm('Hapus anggaran bulan ' + bulan + '?')) return;
      jalankan(async () => {
        pesan((await api('anggaran.php', 'DELETE', { bulan })).pesan);
        await muatAnggaran();
      });
    })
  );
}

saatKirim('form-anggaran', async () => {
  const hasil = await api('anggaran.php', 'POST', {
    bulan: bulanDipilih(),
    batas: Number($('anggaran-batas').value)
  });
  pesan(hasil.pesan);
  await muatAnggaran();
});

/* ========== 8. REKAP (rekap.php) ========== */
async function muatRekap() {
  const { data } = await api('rekap.php?bulan=' + bulanDipilih());
  const isi = [
    buat('div', 'Pemasukan: ' + rupiah(data.total_pemasukan)),
    buat('div', 'Pengeluaran: ' + rupiah(data.total_pengeluaran)),
    buat('div', 'Selisih: ' + rupiah(data.selisih)),
    buat('h3', 'Per Kategori'),
    ...data.per_kategori.map((k) =>
      buat('div', k.kategori + ' (' + k.jenis + '): ' + rupiah(k.total))),
    buat('h3', 'Tren 6 Bulan'),
    ...data.tren.map((t) =>
      buat('div', t.bulan + ': masuk ' + rupiah(t.pemasukan) + ', keluar ' + rupiah(t.pengeluaran)))
  ];
  $('isi-rekap').replaceChildren(...isi);
}

$('anggaran-bulan').addEventListener('change', () =>
  jalankan(() => Promise.all([muatAnggaran(), muatRekap()])));

/* ========== 9. TARGET TABUNGAN (target.php) ========== */

/* ========== 9. TARGET TABUNGAN (target.php) ========== */

async function muatTarget() {
    const { data } = await api('target.php');

    const daftar = $('daftar-target');
    daftar.replaceChildren();

    if (data.length === 0) {
        daftar.append(buat('li', 'Belum ada target tabungan.'));
        return;
    }

    data.forEach((t) => {
        const li = buat('li');
        li.className = 'target-card';

        const terkumpul = Number(t.terkumpul);
        const harga = Number(t.nominal_target);
        const sisa = Math.max(0, harga - terkumpul);
        const persen = Math.min(100, terkumpul / harga * 100);

        // Nama target dan persentase
        const header = buat('div');
        header.className = 'target-header';

        const nama = buat('strong', t.nama);
        const persentase = buat('span', persen.toFixed(1) + '%');
        persentase.className = 'target-persen';

        header.append(nama, persentase);

        // Informasi nominal
        const info = buat('div');
        info.className = 'target-info';

        const kotakHarga = buat('div');
        kotakHarga.append(
            buat('small', 'Harga target'),
            buat('strong', rupiah(harga))
        );

        const kotakTabungan = buat('div');
        kotakTabungan.className = 'target-terkumpul';
        kotakTabungan.append(
            buat('small', 'Uang terkumpul'),
            buat('strong', rupiah(terkumpul))
        );

        info.append(kotakHarga, kotakTabungan);

        // Progress bar
        const progress = document.createElement('progress');
        progress.max = 100;
        progress.value = persen;
        progress.setAttribute('aria-label', 'Progress tabungan ' + t.nama);

        const sisaTarget = buat('small', 'Sisa target: ' + rupiah(sisa));

        // Input nominal tambahan
        const label = buat('label', 'Nominal yang ingin ditabung (Rp)');

        const input = document.createElement('input');
        input.type = 'number';
        input.min = '1';
        input.step = '1';
        input.max = '999999999999';
        input.placeholder = 'Contoh: 50000';

        label.append(input);

        // Tombol menabung
        const btnNabung = tombol('+ Nabung', async () => {
            const nominal = Number(input.value);

            if (!Number.isSafeInteger(nominal) || nominal <= 0) {
                pesan('Masukkan nominal yang valid.', false);
                return;
            }

            btnNabung.disabled = true;
            btnHapus.disabled = true;

            try {
                const hasil = await api(
                    'target.php?aksi=nabung',
                    'POST',
                    {
                        id: Number(t.id),
                        nominal: nominal
                    }
                );

                pesan(hasil.pesan);

                await Promise.all([
                    muatTarget(),
                    muatTransaksi()
                ]);
            } catch (e) {
                pesan(e.message, false);
            } finally {
                btnNabung.disabled = false;
                btnHapus.disabled = false;
            }
        });

        btnNabung.classList.add('primary');

        // Tombol hapus target
        const btnHapus = tombol('Hapus', async () => {
            if (!confirm(
                'Hapus target "' + t.nama +
                '" dan kembalikan tabungan ke saldo?'
            )) return;

            btnNabung.disabled = true;
            btnHapus.disabled = true;

            try {
                const hasil = await api(
                    'target.php',
                    'DELETE',
                    { id: Number(t.id) }
                );

                pesan(hasil.pesan);

                await Promise.all([
                    muatTarget(),
                    muatTransaksi()
                ]);
            } catch (e) {
                pesan(e.message, false);
            } finally {
                btnNabung.disabled = false;
                btnHapus.disabled = false;
            }
        });

        const aksi = buat('div');
        aksi.className = 'target-actions';
        aksi.append(btnNabung, btnHapus);

        li.append(
            header,
            info,
            progress,
            sisaTarget,
            label,
            aksi
        );

        daftar.append(li);
    });
}

// Membuat target tabungan baru
saatKirim('form-target', async () => {
    const hasil = await api('target.php', 'POST', {
        nama: $('target-nama').value,
        nominal_target: Number($('target-nominal').value)
    });

    pesan(hasil.pesan);
    $('form-target').reset();

    await Promise.all([
        muatTarget(),
        muatTransaksi()
    ]);
});


/* ========== 10. MULAI SAAT HALAMAN DIBUKA ========== */
$('tanggal').value = hariIni();
$('anggaran-bulan').value = hariIni().slice(0, 7);
jalankan(cekSesi);
