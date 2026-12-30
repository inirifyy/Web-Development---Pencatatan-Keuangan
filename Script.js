'use strict';
// Alamat dasar endpoint PHP
const API = 'backend/api/';
const $ = (id) => document.getElementById(id);
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
let pemilik = ''; // ID customer yang sedang dikelola admin
const KOLOM = ['keterangan', 'nominal', 'jenis', 'tanggal'];

// Kirim permintaan ke server dan baca respons JSON
async function minta(file, metode = 'GET', data) {
  const opsi = { method: metode, cache: 'no-store' };
  if (data) {
    opsi.headers = { 'Content-Type': 'application/json' };
    opsi.body = JSON.stringify(data);
  }
  let hasil;
  try {
    const res = await fetch(API + file, opsi);
    hasil = await res.json();
  } catch {
    throw new Error('Server tidak merespons dengan benar. Pastikan Apache dan MySQL aktif.');
  }
  if (!hasil.sukses) throw new Error(hasil.pesan);
  return hasil;
}

function tampilPesan(teks, sukses) {
  $('pesan').textContent = teks;
  $('pesan').className = sukses ? 'sukses' : 'gagal';
}

// textContent dipakai agar isi data tidak dijalankan sebagai HTML
function sel(teks, kelas) {
  const td = document.createElement('td');
  td.textContent = teks;
  if (kelas) td.className = kelas;
  return td;
}

function tombol(teks, kelas, aksi) {
  const b = document.createElement('button');
  b.type = 'button';
  b.textContent = teks;
  b.className = kelas;
  b.addEventListener('click', aksi);
  return b;
}

// Ambil data dari database lalu perbarui layar
async function muat() {
  try {
    const { data } = await minta(`read.php?user_id=${pemilik}&jenis=${$('filter').value}`);
    $('saldo').textContent = rupiah.format(data.ringkasan.saldo);
    $('total-masuk').textContent = rupiah.format(data.ringkasan.total_pemasukan);
    $('total-keluar').textContent = rupiah.format(data.ringkasan.total_pengeluaran);
    $('daftar').replaceChildren(...data.transaksi.map((t) => {
      const tr = document.createElement('tr');
      const tanda = t.jenis === 'pemasukan' ? '+ ' : '- ';
      const aksi = document.createElement('div');
      aksi.className = 'aksi';
      aksi.append(tombol('Edit', 'sekunder', () => isiForm(t)), tombol('Hapus', 'hapus', () => hapus(t)));
      const tdAksi = document.createElement('td');
      tdAksi.append(aksi);
      tr.append(sel(t.tanggal.split('-').reverse().join('/')), sel(t.keterangan),
        sel(tanda + rupiah.format(t.nominal), t.jenis), tdAksi);
      return tr;
    }));
    $('kosong').textContent = 'Belum ada transaksi. Tambahkan lewat formulir.';
    $('kosong').hidden = data.transaksi.length > 0;
  } catch (e) {
    $('kosong').hidden = false;
    $('kosong').textContent = 'Data gagal dimuat.';
    tampilPesan(e.message, false);
  }
}

function resetForm() {
  $('form').reset();
  $('id').value = '';
  const kini = new Date();
  kini.setMinutes(kini.getMinutes() - kini.getTimezoneOffset());
  $('tanggal').value = kini.toISOString().slice(0, 10);
  $('judul-form').textContent = 'Tambah transaksi';
  $('simpan').textContent = 'Simpan transaksi';
  $('batal').hidden = true;
}

// Isi formulir dengan data yang akan diubah
function isiForm(t) {
  ['id', ...KOLOM].forEach((k) => { $(k).value = t[k]; });
  $('judul-form').textContent = 'Ubah transaksi';
  $('simpan').textContent = 'Simpan perubahan';
  $('batal').hidden = false;
  $('keterangan').focus();
}

async function hapus(t) {
  if (!confirm(`Hapus transaksi "${t.keterangan}"?`)) return;
  try {
    const hasil = await minta('delete.php', 'DELETE', { id: t.id, user_id: pemilik });
    tampilPesan(hasil.pesan, true);
    if ($('id').value === String(t.id)) resetForm();
  } catch (e) {
    tampilPesan(e.message, false);
  }
  muat();
}

$('form').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const data = Object.fromEntries(KOLOM.map((k) => [k, $(k).value.trim()]));
  // Validasi dasar di sisi klien
  if (!data.keterangan || !/^[1-9]\d{0,11}$/.test(data.nominal) || !data.tanggal) {
    tampilPesan('Lengkapi semua kolom. Nominal harus bilangan bulat positif.', false);
    return;
  }
  data.user_id = pemilik;
  const id = $('id').value;
  if (id) data.id = id;
  $('simpan').disabled = true;
  try {
    const hasil = await minta(id ? 'update.php' : 'create.php', id ? 'PUT' : 'POST', data);
    tampilPesan(hasil.pesan, true);
    resetForm();
    await muat();
  } catch (e) {
    tampilPesan(e.message, false);
  }
  $('simpan').disabled = false;
});

$('batal').addEventListener('click', resetForm);
$('filter').addEventListener('change', muat);
resetForm();
