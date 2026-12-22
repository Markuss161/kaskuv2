@extends('layouts.app')
@section('title', 'Catat Pembelian')
@section('content')
<div class="bar">
    <h1>Catat Pembelian Barang</h1>
    <a class="btn abu" href="{{ route('pembelian.index') }}">&laquo; Riwayat Pembelian</a>
</div>

@if ($errors->any())
    <div class="alert err">
        <ul style="margin:0;padding-left:18px">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($supplier->isEmpty())
    <div class="alert err">
        Belum ada supplier.
        <a href="{{ route('supplier.create') }}">Tambah supplier dulu.</a>
    </div>
@endif

@php $rows = old('items', [['id_produk' => '', 'jumlah' => 1, 'harga_beli' => '']]); @endphp

<form method="POST" action="{{ route('pembelian.store') }}" class="card">
    @csrf

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
        <div class="form-row">
            <label>Toko tujuan</label>
            <input value="{{ $tokoSaya->nama_toko }}" readonly>
            <small>Stok masuk ke toko akun Anda</small>
        </div>
        <div class="form-row">
            <label for="id_supplier">Supplier</label>
            <select id="id_supplier" name="id_supplier">
                <option value="">-- pilih supplier --</option>
                @foreach ($supplier as $s)
                    <option value="{{ $s->id_supplier }}" @selected(old('id_supplier') == $s->id_supplier)>
                        {{ $s->nama_supplier }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <label for="id_dompet">Bayar dari dompet</label>
            <select id="id_dompet" name="id_dompet">
                <option value="">-- pilih dompet --</option>
                @foreach ($dompet as $d)
                    <option value="{{ $d->id_dompet }}" @selected(old('id_dompet') == $d->id_dompet)>
                        {{ $d->label }} (saldo Rp {{ number_format($d->saldo, 0, ',', '.') }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-row">
            <label for="tanggal">Tanggal</label>
            <input type="date" id="tanggal" name="tanggal" max="{{ now()->toDateString() }}"
                   value="{{ old('tanggal', now()->toDateString()) }}">
        </div>
        <div class="form-row">
            <label for="no_faktur">No. faktur</label>
            <input id="no_faktur" name="no_faktur" value="{{ old('no_faktur') }}">
        </div>
    </div>

    <div class="table-wrap" style="margin-top:8px">
        <table>
            <thead>
                <tr><th>Produk</th><th>Jumlah</th><th>Harga beli</th><th class="angka-kanan">Subtotal</th><th></th></tr>
            </thead>
            <tbody id="items">
            @foreach ($rows as $i => $r)
                <tr class="item">
                    <td>
                        <select name="items[{{ $i }}][id_produk]" class="f-produk" style="min-width:220px">
                            <option value="">-- pilih produk --</option>
                            @foreach ($produk as $p)
                                <option value="{{ $p->id_produk }}" data-harga="{{ $p->harga_beli }}"
                                    @selected(($r['id_produk'] ?? '') == $p->id_produk)>
                                    {{ $p->kode_produk }} - {{ $p->nama_produk }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" min="1" step="1" class="f-jumlah" name="items[{{ $i }}][jumlah]"
                               value="{{ $r['jumlah'] ?? 1 }}" style="width:90px"></td>
                    <td><input type="number" min="0" step="0.01" class="f-harga" name="items[{{ $i }}][harga_beli]"
                               value="{{ $r['harga_beli'] ?? '' }}" style="width:130px"></td>
                    <td class="f-sub angka-kanan">Rp 0</td>
                    <td><button type="button" class="btn abu btn-hapus">Hapus</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="bar" style="margin-top:14px">
        <button type="button" id="btn-tambah" class="btn">+ Tambah baris</button>
        <div style="font-size:16px">Total <strong class="angka" id="total" style="display:inline;margin-left:8px">Rp 0</strong></div>
    </div>

    <button type="submit" class="btn" style="margin-top:4px">Simpan Pembelian</button>
</form>

<script>
        const tbody = document.getElementById('items');
        const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

        function hitung() {
            let total = 0;
            tbody.querySelectorAll('tr.item').forEach(tr => {
                const jml = parseFloat(tr.querySelector('.f-jumlah').value) || 0;
                const hrg = parseFloat(tr.querySelector('.f-harga').value) || 0;
                const sub = jml * hrg;
                tr.querySelector('.f-sub').textContent = fmt(sub);
                total += sub;
            });
            document.getElementById('total').textContent = fmt(total);
        }

        function indeksBerikutnya() {
            const semua = [...tbody.querySelectorAll('.f-produk')]
                .map(s => parseInt(s.name.match(/\[(\d+)\]/)[1], 10));
            return Math.max(-1, ...semua) + 1;
        }

        document.getElementById('btn-tambah').addEventListener('click', () => {
            const idx = indeksBerikutnya();
            const baru = tbody.querySelector('tr.item').cloneNode(true);
            baru.querySelectorAll('select, input').forEach(el => {
                el.name = el.name.replace(/items\[\d+\]/, 'items[' + idx + ']');
                el.value = el.classList.contains('f-jumlah') ? 1 : '';
            });
            tbody.appendChild(baru);
            hitung();
        });

        tbody.addEventListener('click', e => {
            if (e.target.classList.contains('btn-hapus')
                && tbody.querySelectorAll('tr.item').length > 1) {
                e.target.closest('tr').remove();
                hitung();
            }
        });

        tbody.addEventListener('change', e => {
            if (e.target.classList.contains('f-produk')) {
                const tr = e.target.closest('tr');
                const harga = e.target.selectedOptions[0]?.dataset.harga;
                const inp = tr.querySelector('.f-harga');
                if (harga && !inp.value) inp.value = parseFloat(harga);
            }
            hitung();
        });
        tbody.addEventListener('input', hitung);

        hitung();
    </script>
@endsection
