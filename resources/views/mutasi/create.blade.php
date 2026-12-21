@extends('layouts.app')
@section('title', 'Buat Mutasi Stok')
@section('content')
@php
    $superadmin = auth()->user()->isSuperadmin();
    $rows = old('items', [['id_produk' => '', 'jumlah' => 1]]);
@endphp

<h1>{{ $superadmin ? 'Buat Mutasi Stok' : 'Ajukan Permintaan Mutasi Stok' }}</h1>

@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

@if ($superadmin)
    <div class="alert warn">Mutasi oleh Super Admin langsung disetujui dan stok berpindah saat disimpan.</div>
@else
    <div class="alert warn">
        Barang diminta dari toko lain ke <strong>{{ $tokoSaya->nama_toko }}</strong>.
        Stok baru berpindah setelah Super Admin menyetujui.
    </div>
@endif

@if ($tokoAsal->isEmpty())
    <div class="alert err">Belum ada toko lain yang aktif sebagai toko asal.</div>
@endif

<form method="POST" action="{{ route('mutasi.store') }}">
    @csrf

    <div class="form-row">
        <label for="id_toko_asal">Toko asal (pengirim barang)</label>
        <select name="id_toko_asal" id="id_toko_asal" required>
            <option value="">-- pilih --</option>
            @foreach ($tokoAsal as $t)
                <option value="{{ $t->id_toko }}" @selected((string) old('id_toko_asal') === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-row">
        <label for="id_toko_tujuan">Toko tujuan (penerima barang)</label>
        @if ($superadmin)
            <select name="id_toko_tujuan" id="id_toko_tujuan" required>
                <option value="">-- pilih --</option>
                @foreach ($tokoTujuan as $t)
                    <option value="{{ $t->id_toko }}" @selected((string) old('id_toko_tujuan') === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
                @endforeach
            </select>
        @else
            <input type="hidden" id="id_toko_tujuan" value="{{ $tokoSaya->id_toko }}">
            <strong>{{ $tokoSaya->nama_toko }}</strong> <small>(toko akun Anda)</small>
        @endif
    </div>

    <div class="form-row">
        <label for="keterangan">Keterangan</label>
        <input type="text" name="keterangan" id="keterangan" maxlength="255" value="{{ old('keterangan') }}">
    </div>

    <table>
        <thead>
        <tr><th>Produk</th><th style="width:110px">Jumlah</th>
            <th style="width:110px;text-align:right">Stok asal</th>
            <th style="width:110px;text-align:right">Stok tujuan</th><th></th></tr>
        </thead>
        <tbody id="items">
        @foreach ($rows as $i => $r)
            <tr class="item">
                <td>
                    <select name="items[{{ $i }}][id_produk]" class="f-produk" required>
                        <option value="">-- pilih produk --</option>
                        @foreach ($produk as $p)
                            <option value="{{ $p->id_produk }}" @selected((string) ($r['id_produk'] ?? '') === (string) $p->id_produk)>
                                {{ $p->kode_produk }} - {{ $p->nama_produk }} ({{ $p->satuan }})
                            </option>
                        @endforeach
                    </select>
                </td>
                <td><input type="number" min="1" step="1" class="f-jumlah" style="width:90px"
                           name="items[{{ $i }}][jumlah]" value="{{ $r['jumlah'] ?? 1 }}" required></td>
                <td class="f-asal" align="right">-</td>
                <td class="f-tujuan" align="right">-</td>
                <td><button type="button" class="btn abu btn-hapus">Hapus</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <p><button type="button" class="btn abu" id="btn-tambah">+ Tambah baris</button></p>

    <button class="btn" type="submit">{{ $superadmin ? 'Simpan dan Pindahkan Stok' : 'Ajukan Permintaan' }}</button>
    <a class="btn abu" href="{{ route('mutasi.index') }}">Batal</a>
</form>

<script>
    const peta  = @json($peta);          // { id_toko: { id_produk: stok } }
    const tbody = document.getElementById('items');
    const asal  = document.getElementById('id_toko_asal');
    const tujuan = document.getElementById('id_toko_tujuan');

    function stokDi(idToko, idProduk) {
        if (!idToko || !idProduk) return '-';
        return (peta[idToko] && peta[idToko][idProduk]) ? peta[idToko][idProduk] : 0;
    }

    function segarkan() {
        tbody.querySelectorAll('tr.item').forEach(tr => {
            const p  = tr.querySelector('.f-produk').value;
            const sa = stokDi(asal.value, p);
            const jml = parseInt(tr.querySelector('.f-jumlah').value, 10) || 0;
            const kolomAsal = tr.querySelector('.f-asal');
            kolomAsal.textContent = sa;
            kolomAsal.style.color = (sa !== '-' && jml > sa) ? '#9b2226' : '';
            tr.querySelector('.f-tujuan').textContent = stokDi(tujuan.value, p);
        });
    }

    function indeksBerikutnya() {
        const semua = [...tbody.querySelectorAll('.f-produk')]
            .map(s => parseInt(s.name.match(/\[(\d+)\]/)[1], 10));
        return Math.max(-1, ...semua) + 1;
    }

    document.getElementById('btn-tambah').addEventListener('click', () => {
        const idx  = indeksBerikutnya();
        const baru = tbody.querySelector('tr.item').cloneNode(true);
        baru.querySelectorAll('select, input').forEach(el => {
            el.name  = el.name.replace(/items\[\d+\]/, 'items[' + idx + ']');
            el.value = el.classList.contains('f-jumlah') ? 1 : '';
        });
        tbody.appendChild(baru);
        segarkan();
    });

    tbody.addEventListener('click', e => {
        if (e.target.classList.contains('btn-hapus') && tbody.querySelectorAll('tr.item').length > 1) {
            e.target.closest('tr').remove();
            segarkan();
        }
    });

    tbody.addEventListener('input', segarkan);
    tbody.addEventListener('change', segarkan);
    asal.addEventListener('change', segarkan);
    tujuan.addEventListener('change', segarkan);

    segarkan();
</script>
@endsection
