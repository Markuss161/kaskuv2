@extends('layouts.app')
@section('title', 'Penjualan')
@section('content')
<style>
    .kasir{display:grid;grid-template-columns:minmax(260px,1fr) minmax(340px,1.5fr);gap:16px;align-items:start}
    .hasil{max-height:420px;overflow:auto;margin-top:8px}
    .hasil .item{display:flex;justify-content:space-between;gap:8px;width:100%;text-align:left;padding:8px;border:0;border-bottom:1px solid #e5eaf0;background:#fff;cursor:pointer;font:inherit}
    .hasil .item:hover:not(:disabled){background:#eef2f7}
    .hasil .item:disabled{opacity:.5;cursor:not-allowed}
    .qty{width:70px}
    .hapus{background:none;border:0;color:#9b2226;cursor:pointer;font-size:16px}
    .baris{display:flex;justify-content:space-between;align-items:center;gap:8px;margin:8px 0}
    .total{font-size:22px;font-weight:700}
    @media(max-width:900px){.kasir{grid-template-columns:1fr}}
</style>

<h1>Penjualan <small>&mdash; {{ $tokoSaya->nama_toko }}</small></h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<div class="kasir">
    <div class="card">
        <input type="text" id="cari" placeholder="Cari nama produk / scan kode, lalu Enter"
               autocomplete="off" autofocus style="width:100%">
        <div id="hasil" class="hasil"></div>
    </div>

    <form method="POST" action="{{ route('penjualan.store') }}" id="form" class="card">
        @csrf
        <table>
            <thead><tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead>
            <tbody id="keranjang"></tbody>
        </table>

        <div class="baris"><span>Subtotal</span><span id="subtotal">0</span></div>
        <div class="baris"><label for="diskon">Diskon (Rp)</label>
            <input type="number" id="diskon" name="diskon" min="0" step="any" value="{{ old('diskon', 0) }}"></div>
        <div class="baris"><strong>Total</strong><span class="total" id="total">0</span></div>
        <div class="baris"><strong>Metode bayar</strong>
            <span>
                <label><input type="radio" name="metode_bayar" value="tunai" @checked(old('metode_bayar', 'tunai') === 'tunai')> Tunai</label>
                &nbsp;
                <label><input type="radio" name="metode_bayar" value="nontunai" @checked(old('metode_bayar') === 'nontunai')> Non-tunai</label>
            </span></div>
        <div class="baris"><label for="bayar">Uang bayar (Rp)</label>
            <input type="number" id="bayar" name="bayar" min="0" step="any" value="{{ old('bayar') }}"></div>
        <div class="baris"><strong>Kembalian</strong><span class="total" id="kembalian">0</span></div>

        <div id="inputan"></div>

        <div id="peringatan" class="alert err" style="display:none"></div>

        <button class="btn" id="simpan" type="submit">Simpan &amp; Cetak Struk</button>
        <button class="btn abu" id="kosongkan" type="button">Kosongkan</button>
    </form>
</div>

<script>
(() => {
    const URL_CARI = @json(route('penjualan.cari'));
    const AWAL     = @json($keranjangLama);

    const $   = id => document.getElementById(id);
    const fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const esc = s => String(s).replace(/[&<>"']/g,
        c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const keranjang = new Map();               // id_produk -> item
    let hasilTerakhir = [];
    let timer;

    AWAL.forEach(p => keranjang.set(+p.id_produk,
        { ...p, id_produk: +p.id_produk, harga_jual: +p.harga_jual, stok: +p.stok, jumlah: +p.jumlah }));

    let sudahCoba = false;      // true setelah kasir pernah menekan Simpan
    const nontunai = () => document.querySelector('input[name=metode_bayar]:checked').value === 'nontunai';
    function subtotalKeranjang() {
        let s = 0;
        keranjang.forEach(i => s += i.harga_jual * i.jumlah);
        return s;
    }

    // Teks masalah, atau '' bila transaksi siap disimpan.
    function periksa() {
        const sub    = subtotalKeranjang();
        const diskon = parseFloat($('diskon').value) || 0;
        const bayar  = parseFloat($('bayar').value)  || 0;
        const total  = Math.max(sub - diskon, 0);

        if (!keranjang.size) return 'Keranjang masih kosong.';
        if (diskon > sub)    return 'Diskon tidak boleh melebihi total belanja.';
        if (!nontunai() && bayar < total) return 'Uang bayar kurang Rp ' + fmt.format(total - bayar) + ' dari total.';
        return '';
    }

    function tampilkanPeringatan() {
        const msg = periksa();
        const el  = $('peringatan');
        el.textContent   = msg;
        el.style.display = msg ? 'block' : 'none';
        return msg;
    }

    function hitung() {
        const sub    = subtotalKeranjang();
        const diskon = parseFloat($('diskon').value) || 0;
        const total  = Math.max(Math.round((sub - diskon) * 100) / 100, 0);
        // Non-tunai: dibayar pas sebesar total, kolom uang bayar dikunci.
        $('bayar').readOnly = nontunai();
        if (nontunai()) $('bayar').value = total;

        const bayar  = parseFloat($('bayar').value)  || 0;
        const kurang = bayar < total;

        $('subtotal').textContent  = fmt.format(sub);
        $('total').textContent     = fmt.format(total);
        $('kembalian').textContent = kurang ? 'Kurang ' + fmt.format(total - bayar) : fmt.format(bayar - total);
        $('kembalian').style.color = kurang ? '#9b2226' : '';
        $('simpan').disabled       = keranjang.size === 0;     // hanya nonaktif bila keranjang kosong

        if (sudahCoba) tampilkanPeringatan();                  // peringatan hilang sendiri saat sudah benar
    }

    function render() {
        const tb = $('keranjang');
        if (!keranjang.size) {
            tb.innerHTML = '<tr><td colspan="5"><small>Keranjang kosong.</small></td></tr>';
            return hitung();
        }
        tb.innerHTML = '';
        keranjang.forEach(i => {
            const tr = document.createElement('tr');
            tr.innerHTML =
                `<td>${esc(i.nama_produk)}<br><small>${esc(i.kode_produk)} &middot; stok ${i.stok}</small></td>` +
                `<td>${fmt.format(i.harga_jual)}</td>` +
                `<td><input type="number" class="qty" min="1" max="${i.stok}" value="${i.jumlah}" data-id="${i.id_produk}"></td>` +
                `<td>${fmt.format(i.harga_jual * i.jumlah)}</td>` +
                `<td><button type="button" class="hapus" data-id="${i.id_produk}" title="Hapus">&times;</button></td>`;
            tb.appendChild(tr);
        });
        hitung();
    }

    function tambah(p) {
        p = { ...p, id_produk: +p.id_produk, harga_jual: +p.harga_jual, stok: +p.stok };
        if (p.stok < 1) { alert(`Stok ${p.nama_produk} habis.`); return; }

        const ada = keranjang.get(p.id_produk);
        if (ada) {
            if (ada.jumlah + 1 > p.stok) { alert(`Stok ${p.nama_produk} hanya ${p.stok}.`); return; }
            ada.jumlah++;
            ada.stok = p.stok;
        } else {
            keranjang.set(p.id_produk, { ...p, jumlah: 1 });
        }
        render();
    }

    function bersihCari() {
        $('cari').value = '';
        $('hasil').innerHTML = '';
        hasilTerakhir = [];
        $('cari').focus();
    }

    async function cari() {
        const q = $('cari').value.trim();
        if (!q) { hasilTerakhir = []; $('hasil').innerHTML = ''; return; }

        try {
            const r = await fetch(URL_CARI + '?q=' + encodeURIComponent(q),
                { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!r.ok) throw new Error(r.status);
            hasilTerakhir = await r.json();
        } catch (err) {
            $('hasil').innerHTML = '<small>Gagal mencari produk.</small>';
            return;
        }

        $('hasil').innerHTML = hasilTerakhir.length
            ? hasilTerakhir.map((p, idx) =>
                `<button type="button" class="item" data-idx="${idx}" ${p.stok < 1 ? 'disabled' : ''}>` +
                `<span>${esc(p.nama_produk)}<br><small>${esc(p.kode_produk)}</small></span>` +
                `<span style="text-align:right">${fmt.format(p.harga_jual)}<br><small>stok ${p.stok}</small></span></button>`
              ).join('')
            : '<small>Produk tidak ditemukan.</small>';
    }

    // --- events
    $('cari').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(cari, 250); });

    $('cari').addEventListener('keydown', async e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        clearTimeout(timer);
        await cari();
        const kode = $('cari').value.trim();
        const p = hasilTerakhir.find(x => x.kode_produk === kode) || (hasilTerakhir.length === 1 ? hasilTerakhir[0] : null);
        if (p) { tambah(p); bersihCari(); }
    });

    $('hasil').addEventListener('click', e => {
        const b = e.target.closest('.item');
        if (!b) return;
        tambah(hasilTerakhir[+b.dataset.idx]);
        bersihCari();
    });

    $('keranjang').addEventListener('change', e => {
        if (!e.target.matches('.qty')) return;
        const item = keranjang.get(+e.target.dataset.id);
        let n = parseInt(e.target.value, 10);
        if (!n || n < 1) n = 1;
        if (n > item.stok) { alert(`Stok ${item.nama_produk} hanya ${item.stok}.`); n = item.stok; }
        item.jumlah = n;
        render();
    });

    $('keranjang').addEventListener('click', e => {
        const b = e.target.closest('.hapus');
        if (b) { keranjang.delete(+b.dataset.id); render(); }
    });

    $('diskon').addEventListener('input', hitung);
    $('bayar').addEventListener('input', hitung);
        document.querySelectorAll('input[name=metode_bayar]').forEach(r => r.addEventListener('change', () => {
        if (!nontunai()) $('bayar').value = '';     // kembali ke tunai: kasir mengisi uang bayar lagi
        hitung();
    }));

    $('kosongkan').addEventListener('click', () => {
        if (keranjang.size && confirm('Kosongkan keranjang?')) { keranjang.clear(); render(); }
    });

    $('form').addEventListener('submit', e => {
        try {
            sudahCoba = true;

            // Isi keranjang selalu ikut dikirim.
            const box = $('inputan');
            box.innerHTML = '';
            let n = 0;
            keranjang.forEach(i => {
                box.insertAdjacentHTML('beforeend',
                    `<input type="hidden" name="items[${n}][id_produk]" value="${i.id_produk}">` +
                    `<input type="hidden" name="items[${n}][jumlah]" value="${i.jumlah}">`);
                n++;
            });

            if (tampilkanPeringatan()) {          // ada masalah: batalkan kirim, tampilkan pesan
                e.preventDefault();
                $('bayar').focus();
                return;
            }

            $('simpan').disabled = true;          // cegah klik ganda
        } catch (err) {
            e.preventDefault();                   // jangan kirim form setengah jadi
            console.error(err);
            alert('Terjadi kesalahan di halaman kasir. Muat ulang halaman lalu coba lagi.');
        }
    });

    render();
})();
</script>
@endsection
