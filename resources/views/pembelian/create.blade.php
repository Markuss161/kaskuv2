<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Catat Pembelian</title></head>
<body>
    <h1>Catat Pembelian Barang</h1>
    <p><a href="{{ route('pembelian.index') }}">&laquo; Riwayat</a></p>

    @if ($errors->any())
        <ul style="color:red">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    @endif

    @if ($supplier->isEmpty())
        <p style="color:red">Belum ada supplier. <a href="{{ route('supplier.create') }}">Tambah supplier dulu.</a></p>
    @endif

    @php $rows = old('items', [['id_produk' => '', 'jumlah' => 1, 'harga_beli' => '']]); @endphp

    <form method="POST" action="{{ route('pembelian.store') }}">
        @csrf

        <p>Toko tujuan<br>
   <strong>{{ $tokoSaya->nama_toko }}</strong>
   <small>(stok masuk ke toko akun Anda)</small></p>

        <p>Supplier<br>
           <select name="id_supplier">
               <option value="">-- pilih --</option>
               @foreach ($supplier as $s)
                   <option value="{{ $s->id_supplier }}" @selected(old('id_supplier') == $s->id_supplier)>{{ $s->nama_supplier }}</option>
               @endforeach
           </select></p>

        <p>Bayar dari dompet<br>
           <select name="id_dompet">
               <option value="">-- pilih --</option>
               @foreach ($dompet as $d)
                   <option value="{{ $d->id_dompet }}" @selected(old('id_dompet') == $d->id_dompet)>
                       {{ $d->label }} (saldo Rp {{ number_format($d->saldo, 0, ',', '.') }})
                   </option>
               @endforeach
           </select></p>

        <p>Tanggal<br>
           <input type="date" name="tanggal" max="{{ now()->toDateString() }}"
                  value="{{ old('tanggal', now()->toDateString()) }}"></p>

        <p>No. faktur<br>
           <input name="no_faktur" value="{{ old('no_faktur') }}"></p>

        <table border="1" cellpadding="6">
            <thead>
                <tr><th>Produk</th><th>Jumlah</th><th>Harga beli</th><th>Subtotal</th><th></th></tr>
            </thead>
            <tbody id="items">
            @foreach ($rows as $i => $r)
                <tr class="item">
                    <td>
                        <select name="items[{{ $i }}][id_produk]" class="f-produk">
                            <option value="">-- pilih produk --</option>
                            @foreach ($produk as $p)
                                <option value="{{ $p->id_produk }}" data-harga="{{ $p->harga_beli }}"
                                    @selected(($r['id_produk'] ?? '') == $p->id_produk)>
                                    {{ $p->kode_produk }} - {{ $p->nama_produk }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" min="1" step="1" class="f-jumlah"
                               name="items[{{ $i }}][jumlah]" value="{{ $r['jumlah'] ?? 1 }}"></td>
                    <td><input type="number" min="0" step="0.01" class="f-harga"
                               name="items[{{ $i }}][harga_beli]" value="{{ $r['harga_beli'] ?? '' }}"></td>
                    <td class="f-sub" align="right">0</td>
                    <td><button type="button" class="btn-hapus">Hapus</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <p><button type="button" id="btn-tambah">+ Tambah baris</button></p>
        <p>Total: <strong id="total">0</strong></p>

        <button type="submit">Simpan Pembelian</button>
    </form>

    <script>
        const tbody = document.getElementById('items');
        const fmt = n => Math.round(n).toLocaleString('id-ID');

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
</body>
</html>
