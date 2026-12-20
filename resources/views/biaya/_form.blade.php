@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<form method="POST" action="{{ $action }}" class="card"
      style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:end">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="form-row" style="margin:0">
        <label>Jenis biaya</label>
        <select name="id_kategori_biaya" id="kategori" required>
            <option value="">- pilih -</option>
            @foreach ($kategori as $k)
                <option value="{{ $k->id_kategori_biaya }}" data-sewa="{{ $k->isSewa() ? 1 : 0 }}"
                    @selected(old('id_kategori_biaya', $biaya->id_kategori_biaya) == $k->id_kategori_biaya)>
                    {{ $k->nama_kategori_biaya }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-row" style="margin:0">
        <label>Bulan</label>
        <select name="periode_bulan" required>
            @foreach (\App\Models\BiayaOperasional::BULAN as $no => $nama)
                <option value="{{ $no }}" @selected(old('periode_bulan', $biaya->periode_bulan) == $no)>{{ $nama }}</option>
            @endforeach
        </select>
    </div>

    <div class="form-row" style="margin:0">
        <label>Tahun</label>
        <input type="number" name="periode_tahun" min="2000" max="2100"
               value="{{ old('periode_tahun', $biaya->periode_tahun) }}" required>
    </div>

    <div class="form-row" style="margin:0">
        <label>Nominal (Rp)</label>
        <input type="number" name="jumlah" min="1" step="any"
               value="{{ old('jumlah', $biaya->jumlah) }}" required>
    </div>

    <div class="form-row" style="margin:0">
        <label>Bayar dari dompet</label>
        <select name="id_dompet" required>
            <option value="">- pilih -</option>
            @foreach ($dompet as $d)
                <option value="{{ $d->id_dompet }}" @selected(old('id_dompet') == $d->id_dompet)>
                    {{ $d->label }} (saldo Rp {{ number_format($d->saldo, 0, ',', '.') }})
                </option>
            @endforeach
        </select>
    </div>

    <div class="form-row" style="margin:0">
        <label>Tanggal bayar</label>
        <input type="date" name="tanggal_bayar" max="{{ now()->toDateString() }}"
               value="{{ old('tanggal_bayar', $biaya->tanggal_bayar?->format('Y-m-d')) }}" required>
    </div>

    <div class="form-row sewa" style="margin:0">
        <label>Tanggal mulai sewa</label>
        <input type="date" name="tanggal_mulai"
               value="{{ old('tanggal_mulai', $biaya->tanggal_mulai?->format('Y-m-d')) }}">
    </div>

    <div class="form-row sewa" style="margin:0">
        <label>Tanggal berakhir sewa</label>
        <input type="date" name="tanggal_selesai"
               value="{{ old('tanggal_selesai', $biaya->tanggal_selesai?->format('Y-m-d')) }}">
    </div>

    <div class="form-row" style="margin:0;grid-column:1 / -1">
        <label>Keterangan</label>
        <input type="text" name="keterangan" maxlength="255" style="max-width:none"
               value="{{ old('keterangan', $biaya->keterangan) }}">
    </div>

    <div style="grid-column:1 / -1">
        <button class="btn" type="submit">Simpan</button>
        @isset($batal) <a class="btn abu" href="{{ $batal }}">Batal</a> @endisset
    </div>
</form>

<script>
(() => {
    const sel = document.getElementById('kategori');
    if (!sel) return;

    const atur = () => {
        const sewa = sel.options[sel.selectedIndex]?.dataset.sewa === '1';
        document.querySelectorAll('.sewa').forEach(el => {
            el.style.display = sewa ? '' : 'none';
            const input = el.querySelector('input');
            if (input) input.required = sewa;
        });
    };

    sel.addEventListener('change', atur);
    atur();
})();
</script>
