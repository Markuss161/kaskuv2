<div>
    <!-- Because you are alive, everything is possible. - Thich Nhat Hanh -->
</div>
@if ($errors->any())
    <div class="alert err"><ul style="margin:0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul></div>
@endif

<form method="POST" action="{{ $action }}" class="card"
      style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;align-items:end">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="form-row" style="margin:0">
        <label>Nama</label>
        <input type="text" name="nama" maxlength="100" value="{{ old('nama', $pegawai->nama) }}" required>
    </div>

    <div class="form-row" style="margin:0">
        <label>Jabatan</label>
        <input type="text" name="jabatan" maxlength="50" value="{{ old('jabatan', $pegawai->jabatan) }}" placeholder="Contoh: Kasir, Pramuniaga">
    </div>

    <div class="form-row" style="margin:0">
        <label>No. HP</label>
        <input type="text" name="no_hp" maxlength="20" value="{{ old('no_hp', $pegawai->no_hp) }}">
    </div>

    <div class="form-row" style="margin:0">
        <label>Gaji pokok (Rp)</label>
        <input type="number" name="gaji_pokok" min="1" step="any" value="{{ old('gaji_pokok', $pegawai->gaji_pokok ? (float) $pegawai->gaji_pokok : '') }}" required>
    </div>

    <div style="grid-column:1 / -1">
        <button class="btn" type="submit">Simpan</button>
        <a class="btn abu" href="{{ $batal }}">Batal</a>
    </div>
</form>
