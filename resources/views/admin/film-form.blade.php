@extends('layout')

@section('title', $film->exists ? 'Ubah film' : 'Tambah film')

@section('content')
<section class="page-intro page-intro--compact"><p class="eyebrow"><span class="eyebrow__line"></span> Kelola katalog</p><h1>{{ $film->exists ? 'Ubah film' : 'Tambah film' }}</h1><p>Lengkapi informasi untuk menampilkan film di katalog.</p></section>
@include('admin.nav')
<form class="form-panel form-stack" id="film-form" method="post" enctype="multipart/form-data" action="{{ $film->exists ? route('admin.films.update', $film) : route('admin.films.store') }}" novalidate>@csrf
  @if($film->exists)@method('PUT')@endif
  <div class="form-panel__heading"><p class="eyebrow"><span class="eyebrow__line"></span> Detail film</p><p>Kolom bertanda wajib harus diisi.</p></div>
  <div class="form-grid">
    <label class="form-grid__wide">Judul <span class="required-mark">*</span><input name="title" value="{{ old('title', $film->title) }}" required>@error('title')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    <div class="form-grid__wide">
      @php
        $selectedGenres = old('_token')
          ? (array) old('genres', [])
          : ($film->relationLoaded('genres') && $film->genres->isNotEmpty()
              ? $film->genres->pluck('name')->all()
              : ($film->genre ? [$film->genre] : []));
      @endphp
      <span style="display:block;font-size:.82rem;font-weight:600;color:#e5e5e5;margin-bottom:.45rem;">Genre <span class="field-hint">(Bisa pilih lebih dari 1)</span></span>
      @if($genres->isEmpty())
        <span class="field-hint">Tambahkan genre terlebih dahulu di <a href="{{ route('admin.genres.index') }}">kelola genre</a>.</span>
      @else
        <div style="display:flex;flex-wrap:wrap;gap:.55rem .9rem;padding:.75rem;border:1px solid var(--color-border);border-radius:8px;background:rgba(255,255,255,.02);">
          @foreach($genres as $genre)
            <label style="display:inline-flex;flex-direction:row;align-items:center;gap:.45rem;margin:0;cursor:pointer;font-size:.86rem;font-weight:500;">
              <input type="checkbox" name="genres[]" value="{{ $genre->name }}" @checked(in_array($genre->name, $selectedGenres, true)) style="width:auto;min-height:0;accent-color:var(--netflix-red);">
              <span>{{ $genre->name }}</span>
            </label>
          @endforeach
        </div>
      @endif
      @error('genres')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror
      @error('genres.*')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror
    </div>
    <label class="form-grid__wide">Sinopsis <span class="required-mark">*</span><textarea name="synopsis" rows="5" required>{{ old('synopsis', $film->synopsis) }}</textarea>@error('synopsis')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    <label class="form-grid__wide">Unggah poster <span class="field-hint">JPG, PNG, atau WebP; maksimal 4 MB. Di Vercel tanpa R2, disarankan pakai URL poster publik di bawah.</span><input type="file" name="poster_file" id="inp-poster-file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><span id="poster-file-client-err" style="display:none;color:var(--netflix-red);font-size:.8rem;font-weight:600;"></span>@error('poster_file')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    @if($film->poster_url && !str_starts_with($film->poster_url, 'http://') && !str_starts_with($film->poster_url, 'https://'))
    <p class="field-hint form-grid__wide">Poster {{ str_starts_with($film->poster_url, 'local:') ? 'lokal' : 'R2' }} saat ini: {{ $film->poster_url }}. Unggah file baru untuk menggantinya.</p>
    @endif
    <label class="form-grid__wide">Atau URL poster publik<input type="url" name="poster_url" value="{{ old('poster_url', str_starts_with((string) $film->poster_url, 'http') ? $film->poster_url : '') }}" placeholder="https://..."><span class="field-hint">Opsional, untuk mempertahankan poster eksternal lama. File yang diunggah di atas akan diprioritaskan.</span>@error('poster_url')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    @php
      $curHours = intdiv((int) ($film->duration_minutes ?? 0), 60);
      $curMinutes = ((int) ($film->duration_minutes ?? 0)) % 60;
      $curSeconds = (int) ($film->duration_seconds ?? 0);
    @endphp
    <div class="form-grid__wide">
      <label style="margin-bottom:.35rem;">Durasi Film <span class="field-hint">(Jam · Menit · Detik)</span></label>
      <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem;">
        <label style="font-size:.78rem;font-weight:500;color:#bbb;">Jam
          <input type="number" name="duration_hours" id="inp-dur-h" min="0" max="24" value="{{ old('duration_hours', $curHours) }}" placeholder="0">
        </label>
        <label style="font-size:.78rem;font-weight:500;color:#bbb;">Menit
          <input type="number" name="duration_minutes_part" id="inp-dur-m" min="0" max="1440" value="{{ old('duration_minutes_part', $curMinutes) }}" placeholder="0">
        </label>
        <label style="font-size:.78rem;font-weight:500;color:#bbb;">Detik
          <input type="number" name="duration_seconds" id="inp-dur-s" min="0" max="3599" value="{{ old('duration_seconds', $curSeconds) }}" placeholder="0">
        </label>
      </div>
      <span class="field-hint" id="dur-preview" style="display:block;margin-top:.35rem;"></span>
      @error('duration_hours')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;display:block;">{{ $message }}</span>@enderror
      @error('duration_minutes_part')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;display:block;">{{ $message }}</span>@enderror
      @error('duration_seconds')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;display:block;">{{ $message }}</span>@enderror
    </div>
    <label>Akses<select name="access">@foreach(['premium','free'] as $o)<option value="{{ $o }}" @selected(old('access', $film->access)===$o)>{{ $o === 'free' ? 'Gratis' : 'Premium' }}</option>@endforeach</select>@error('access')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    <label>Status<select name="status" id="inp-status">@foreach(['draft','published','hidden','archived'] as $o)<option value="{{ $o }}" @selected(old('status', $film->status)===$o)>{{ ucfirst($o) }}</option>@endforeach</select>@error('status')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    @php $isFeaturedChecked = old('_token') ? (bool) old('is_featured') : (bool) $film->is_featured; @endphp
    <label class="form-grid__wide" style="display:flex;flex-direction:row;align-items:center;gap:.65rem;cursor:pointer;">
      <input type="checkbox" name="is_featured" value="1" @checked($isFeaturedChecked) style="width:auto;min-height:0;accent-color:var(--netflix-red);">
      <span>Jadikan Film Pilihan (Banner Utama) <span class="field-hint" style="display:inline;">— Otomatis menggantikan film pilihan sebelumnya jika dicentang.</span></span>
    </label>
    <label class="form-grid__wide">Sumber video<select name="video_provider">@foreach(['r2'=>'Cloudflare R2 (nama file, mis. films/judul.mp4)','youtube'=>'YouTube (ID video)','mp4'=>'MP4 (URL)','hls'=>'HLS .m3u8 (URL)'] as $k=>$l)<option value="{{ $k }}" @selected(old('video_provider', $film->video_provider)===$k)>{{ $l }}</option>@endforeach</select>@error('video_provider')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    <label class="form-grid__wide">ID / URL / key objek video<input name="video_ref" id="inp-video-ref" value="{{ old('video_ref', $film->video_ref) }}"><span class="field-hint">Wajib jika status Published. Untuk YouTube, tempel ID atau URL video. Untuk Cloudflare R2, isi key objek seperti films/film-1.mp4.</span>@error('video_ref')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
    <label class="form-grid__wide">Catatan hak penggunaan <span class="field-hint">Wajib jika status Published. Jelaskan izin untuk video, musik, pemeran, dan lokasi.</span><textarea name="rights_note" id="inp-rights-note" rows="3">{{ old('rights_note', $film->rights_note) }}</textarea>@error('rights_note')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror</label>
  </div>
  <div class="form-actions"><a class="btn btn--outline" href="{{ route('admin.films.index') }}">Batal</a><button class="btn btn--primary">Simpan film</button></div>
</form>
<script>
  (function() {
    const h = document.getElementById('inp-dur-h');
    const m = document.getElementById('inp-dur-m');
    const s = document.getElementById('inp-dur-s');
    const preview = document.getElementById('dur-preview');
    function updatePreview() {
      if (!preview) return;
      const totalSec = (parseInt(h?.value || 0, 10) * 3600) + (parseInt(m?.value || 0, 10) * 60) + parseInt(s?.value || 0, 10);
      const hv = Math.floor(totalSec / 3600);
      const mv = Math.floor((totalSec % 3600) / 60);
      const sv = totalSec % 60;
      const parts = [];
      if (hv > 0) parts.push(hv + ' jam');
      if (mv > 0) parts.push(mv + ' menit');
      if (sv > 0) parts.push(sv + ' detik');
      preview.textContent = parts.length ? 'Tampil ke pengguna: ' + parts.join(' ') : 'Durasi belum diisi (tidak ditampilkan)';
    }
    [h, m, s].forEach(el => el && el.addEventListener('input', updatePreview));
    updatePreview();

    // Validasi ukuran file poster (maks 4 MB) sebelum submit
    const posterInp = document.getElementById('inp-poster-file');
    const posterErr = document.getElementById('poster-file-client-err');
    const form = document.getElementById('film-form');
    if (posterInp && posterErr) {
      posterInp.addEventListener('change', function() {
        const file = this.files && this.files[0];
        if (file && file.size > 4 * 1024 * 1024) {
          posterErr.textContent = 'Ukuran file terlalu besar (' + (file.size / 1024 / 1024).toFixed(1) + ' MB). Maksimal 4 MB.';
          posterErr.style.display = 'block';
        } else {
          posterErr.style.display = 'none';
        }
      });
    }
    if (form) {
      form.addEventListener('submit', function(e) {
        const file = posterInp && posterInp.files && posterInp.files[0];
        if (file && file.size > 4 * 1024 * 1024) {
          e.preventDefault();
          posterErr.textContent = 'Ukuran file terlalu besar (' + (file.size / 1024 / 1024).toFixed(1) + ' MB). Maksimal 4 MB.';
          posterErr.style.display = 'block';
          posterInp.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      });
    }
  })();
</script>
@endsection
