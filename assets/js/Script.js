'use strict';

const API = 'backend/api/';
const $ = (id) => document.getElementById(id);
const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

// Tanggal lokal (bukan UTC), format YYYY-MM-DD
const hariIni = () => {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 10);
};

let timerPesan;
function pesan(teks, sukses = true) {
  const el = $('pesan-notifikasi');
  el.textContent = teks;
  el.className = 'alert ' + (sukses ? 'sukses' : 'gagal');
  el.hidden = false;
  clearTimeout(timerPesan);
  timerPesan = setTimeout(() => (el.hidden = true), 4000);
}

async function api(url, method = 'GET', body) {
  const opsi = { method, credentials: 'same-origin' };
  if (body) {
    opsi.headers = { 'Content-Type': 'application/json' };
    opsi.body = JSON.stringify(body);
  }
  const res = await fetch(API + url, opsi);
  const json = await res.json().catch(() => null);
  if (!res.ok || !json || json.sukses === false) {
    if (res.status === 401 && !$('app-utama').hidden) tampilLogin();
    const err = new Error(json?.pesan || 'Terjadi kesalahan server (' + res.status + ').');
    err.status = res.status;
    throw err;
  }
  return json;
}

// Menjalankan aksi dan menampilkan pesan jika gagal
async function aman(fn) {
  try { await fn(); } catch (e) { pesan(e.message, false); }
}

function saatSubmit(id, fn) {
  $(id).addEventListener('submit', (e) => {
    e.preventDefault();
    const tombol = e.target.querySelector('[type="submit"]');
    tombol.disabled = true;
    aman(fn).finally(() => (tombol.disabled = false));
  });
}

function buat(tag, teks, kelas) {
  const el = document.createElement(tag);
  if (teks !== undefined) el.textContent = teks;
  if (kelas) el.className = kelas;
  return el;
}

function tombol(teks, aksi) {
  const b = buat('button', teks, 'btn');
  b.type = 'button';
  b.addEventListener('click', aksi);
  return b;
}

/* ===== AUTENTIKASI ===== */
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
  let data;
  try {
    data = (await api('auth.php?aksi=sesi')).data;
  } catch (e) {
    tampilLogin();
    if (e.status !== 401) pesan(e.message, false);
    return;
  }
  const user = data?.user;
  if (!user?.nama) return tampilLogin();

  $('nama-pengguna').textContent = user.nama;
  $('section-auth').hidden = true;
  $('app-utama').hidden = false;
  $('auth-status').hidden = false;
  aman(muatKategori);
  aman(muatTransaksi);
  aman(muatAnggaran);
  aman(muatRekap);
  aman(muatTarget);
}

$('tab-masuk').addEventListener('click', () => pilihTab(false));
$('tab-daftar').addEventListener('click', () => pilihTab(true));

saatSubmit('form-masuk', async () => {
  await api('auth.php?aksi=masuk', 'POST', {
    email: $('masuk-email').value.trim(),
    password: $('masuk-password').value
  });
  $('form-masuk').reset();
  await cekSesi();
});

saatSubmit('form-daftar', async () => {
  const hasil = await api('auth.php?aksi=daftar', 'POST', {
    nama: $('daftar-nama').value.trim(),
    email: $('daftar-email').value.trim(),
    password: $('daftar-password').value
  });
  pesan(hasil.pesan);
  $('form-daftar').reset();
  pilihTab(false);
  await cekSesi();
});

$('btn-keluar').addEventListener('click', () => aman(async () => {
  await api('auth.php?aksi=keluar', 'POST', {});
  location.reload();
}));

/* ===== KATEGORI ===== */
let kategori = [];

async function muatKategori() {
  const data = (await api('kategori.php')).data;
  kategori = data?.kategori || data || [];
  isiKategori();
}

function isiKategori(terpilih) {
  // Mendukung daftar biasa atau dikelompokkan per jenis
  const daftar = Array.isArray(kategori) ? kategori : kategori[$('jenis').value] || [];
  const cocok = daftar.filter((k) => !k.jenis || k.jenis === $('jenis').value);
  $('kategori').replaceChildren(...cocok.map((k) => {
    const nama = typeof k === 'string' ? k : k.nama;
    return new Option(nama, nama);
  }));
  if (terpilih) $('kategori').value = terpilih;
}

$('jenis').addEventListener('change', () => isiKategori());

/* ===== TRANSAKSI (CRUD) ===== */
async function muatTransaksi() {
  const q = new URLSearchParams();
  if ($('filter-jenis').value) q.set('jenis', $('filter-jenis').value);
  if ($('filter-bulan').value) q.set('bulan', $('filter-bulan').value);
  const { data } = await api('read.php?' + q);

  $('sisa-saldo').textContent = rupiah(data.ringkasan.saldo);
  $('total-pemasukan').textContent = rupiah(data.ringkasan.total_pemasukan);
  $('total-pengeluaran').textContent = rupiah(data.ringkasan.total_pengeluaran);

  const baris = data.transaksi.map((t) => {
    const tr = buat('tr');
    [t.tanggal, t.keterangan, t.kategori, t.jenis, rupiah(t.nominal)]
      .forEach((v) => tr.append(buat('td', v)));
    const aksi = buat('td');
    aksi.append(tombol('Ubah', () => isiForm(t)), tombol('Hapus', () => hapus(t)));
    tr.append(aksi);
    return tr;
  });

  if (!baris.length) {
    const tr = buat('tr');
    const td = buat('td', 'Belum ada transaksi.');
    td.colSpan = 6;
    tr.append(td);
    baris.push(tr);
  }
  $('tabel-transaksi').replaceChildren(...baris);
}

function isiForm(t) {
  $('transaksi-id').value = t.id;
  $('keterangan').value = t.keterangan;
  $('nominal').value = t.nominal;
  $('jenis').value = t.jenis;
  $('tanggal').value = t.tanggal;
  isiKategori(t.kategori);
  $('form-transaksi').scrollIntoView({ behavior: 'smooth' });
}

function segarkan() {
  return Promise.all([muatTransaksi(), muatAnggaran(), muatRekap()]);
}

function hapus(t) {
  if (!confirm('Hapus transaksi "' + t.keterangan + '"?')) return;
  aman(async () => {
    const hasil = await api('delete.php', 'DELETE', { id: Number(t.id) });
    pesan(hasil.pesan);
    if ($('transaksi-id').value === String(t.id)) resetTransaksi();
    await segarkan();
  });
}

function resetTransaksi() {
  $('form-transaksi').reset();
  $('transaksi-id').value = '';
  $('tanggal').value = hariIni();
  isiKategori();
}

saatSubmit('form-transaksi', async () => {
  const id = $('transaksi-id').value;
  const isi = {
    keterangan: $('keterangan').value.trim(),
    nominal: Number($('nominal').value),
    jenis: $('jenis').value,
    tanggal: $('tanggal').value,
    kategori: $('kategori').value
  };
  if (id) isi.id = Number(id);
  const hasil = await api(id ? 'update.php' : 'create.php', id ? 'PUT' : 'POST', isi);
  pesan(hasil.pesan);
  resetTransaksi();
  await segarkan();
});

$('filter-jenis').addEventListener('change', () => aman(muatTransaksi));
$('filter-bulan').addEventListener('change', () => {
  const b = $('filter-bulan').value;
  document.querySelector('a[href*="ekspor.php"]').href = API + 'ekspor.php' + (b ? '?bulan=' + b : '');
  aman(muatTransaksi);
});

/* ===== ANGGARAN & REKAP ===== */
const bulanDipilih = () => $('anggaran-bulan').value || hariIni().slice(0, 7);

async function muatAnggaran() {
  const bulan = bulanDipilih();
  const { data } = await api('anggaran.php?bulan=' + bulan);
  const el = $('info-anggaran');
  $('anggaran-batas').value = data.batas || '';

  if (data.status === 'belum_diatur') {
    el.replaceChildren(
      buat('div', 'Anggaran bulan ini belum diatur.'),
      buat('div', 'Terpakai: ' + rupiah(data.terpakai))
    );
    return;
  }

  const status = { aman: 'Aman', waspada: 'Waspada', habis: 'Habis' };
  el.replaceChildren(
    buat('div', 'Batas: ' + rupiah(data.batas)),
    buat('div', `Terpakai: ${rupiah(data.terpakai)} (${data.persen}%)`),
    buat('div', 'Sisa: ' + rupiah(data.sisa)),
    buat('div', 'Status: ' + (status[data.status] || data.status)),
    tombol('Hapus Anggaran', () => {
      if (!confirm('Hapus anggaran bulan ' + bulan + '?')) return;
      aman(async () => {
        pesan((await api('anggaran.php', 'DELETE', { bulan })).pesan);
        await muatAnggaran();
      });
    })
  );
}

async function muatRekap() {
  const { data } = await api('rekap.php?bulan=' + bulanDipilih());
  const isi = [
    buat('div', 'Pemasukan: ' + rupiah(data.total_pemasukan)),
    buat('div', 'Pengeluaran: ' + rupiah(data.total_pengeluaran)),
    buat('div', 'Selisih: ' + rupiah(data.selisih)),
    buat('h3', 'Per Kategori')
  ];
  data.per_kategori.forEach((k) =>
    isi.push(buat('div', `${k.kategori} (${k.jenis}): ${rupiah(k.total)}`)));
  if (!data.per_kategori.length) isi.push(buat('div', 'Belum ada transaksi.'));

  isi.push(buat('h3', 'Tren 6 Bulan'));
  data.tren.forEach((t) => isi.push(buat('div',
    `${t.bulan}: masuk ${rupiah(t.pemasukan)}, keluar ${rupiah(t.pengeluaran)}`)));
  $('isi-rekap').replaceChildren(...isi);
}

$('anggaran-bulan').addEventListener('change', () => {
  aman(muatAnggaran);
  aman(muatRekap);
});

saatSubmit('form-anggaran', async () => {
  const hasil = await api('anggaran.php', 'POST', {
    bulan: bulanDipilih(),
    batas: Number($('anggaran-batas').value)
  });
  pesan(hasil.pesan);
  await muatAnggaran();
});

/* ===== TARGET TABUNGAN ===== */
async function muatTarget() {
  const data = (await api('target.php')).data;
  const daftar = data || [];

  $('daftar-target').replaceChildren(...daftar.map((t) => {
    const li = buat('li');
    li.append(
      buat('div', `${t.nama}: ${rupiah(t.terkumpul)} / ${rupiah(t.nominal_target)} (${t.persen}%)`),
      tombol('Ubah', () => {
        $('target-id').value = t.id;
        $('target-nama').value = t.nama;
        $('target-nominal').value = t.nominal_target;
        $('target-terkumpul').value = t.terkumpul;
      }),
      tombol('Hapus', () => {
        if (!confirm('Hapus target "' + t.nama + '"?')) return;
        aman(async () => {
          pesan((await api('target.php', 'DELETE', { id: Number(t.id) })).pesan);
          $('form-target').reset();
          $('target-id').value = '';
          await muatTarget();
        });
      })
    );
    return li;
  }));
}

saatSubmit('form-target', async () => {
  const id = $('target-id').value;
  const isi = {
    nama: $('target-nama').value.trim(),
    nominal_target: Number($('target-nominal').value),
    terkumpul: Number($('target-terkumpul').value)
  };
  if (id) isi.id = Number(id);
  pesan((await api('target.php', id ? 'PUT' : 'POST', isi)).pesan);
  $('form-target').reset();
  $('target-id').value = '';
  await muatTarget();
});

/* ===== MULAI ===== */
$('tanggal').value = hariIni();
$('anggaran-bulan').value = hariIni().slice(0, 7);
cekSesi();
