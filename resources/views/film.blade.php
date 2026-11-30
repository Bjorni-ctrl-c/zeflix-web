@extends('layout')

@section('title', $film->title.' — Zeflix')

@section('hero')
@php
$posterUrl = $film->posterImageUrl();
$matchRate = $film->match_rate ?? 98;
$ageRating = $film->age_rating ?? '16+';
$quality = $film->quality ?? '4K UHD';
@endphp
<section class="film-hero" @if($posterUrl) style="--hero-image:url('{{ $posterUrl }}')" @endif>
  <div class="film-hero__inner">
    <a class="back-link" href="{{ route('catalog') }}"><span aria-hidden="true">←</span> Kembali ke katalog</a>
    <div class="film-hero__content">
      <div class="billboard-badge">
        <span class="billboard-badge__n">Z</span>
        <span class="billboard-badge__text">FILM PILIHAN ZEFLIX</span>
      </div>

      <h1>{{ $film->title }}</h1>

      <div class="film-meta">
        <span class="age-badge">{{ $ageRating }}</span>
        <span class="quality-badge">{{ $quality }}</span>
        @if($film->formattedDuration())
          <span>{{ $film->formattedDuration() }}</span>
        @endif
        @if($film->genre)
          <span class="film-meta__genre">{{ $film->genre }}</span>
        @endif
        <span class="badge {{ $film->access === 'free' ? 'badge--free' : 'badge--premium' }}">
          {{ $film->access === 'free' ? 'Gratis' : 'Premium' }}
        </span>
        @if(($reviewCount ?? 0) > 0)
          <span style="color:#f5c518;font-weight:700;">★ {{ number_format((float) $avgRating, 1) }} <span style="color:#bbb;font-weight:400;">({{ $reviewCount }} ulasan)</span></span>
        @endif
      </div>

      @php
        $isLongSynopsis = mb_strlen((string) $film->synopsis) > 200 || substr_count((string) $film->synopsis, "\n") >= 2;
      @endphp
      <p id="film-hero-synopsis" class="film-hero__synopsis {{ $isLongSynopsis ? 'synopsis-clamp' : '' }}">{!! nl2br(e($film->synopsis)) !!}</p>
      @if($isLongSynopsis)
        <button type="button" class="synopsis-toggle js-synopsis-toggle" data-target="film-hero-synopsis" aria-expanded="false">Baca selengkapnya</button>
      @else
        <div style="margin-bottom: 1rem;"></div>
      @endif

      <div class="film-hero__actions">
        @if($can)
          <a class="btn btn--netflix-play" href="{{ route('watch', $film) }}">
            <span aria-hidden="true">▶</span>
            @if($progress && $progress->progress_percent > 0 && $progress->progress_percent < 95)
              Lanjutkan Menonton ({{ $progress->progress_percent }}%)
            @else
              Putar Sekarang
            @endif
          </a>
        @elseif(auth()->check())
          <a class="btn btn--netflix-play" href="{{ route('checkout.page') }}">
            <span aria-hidden="true">&#9655;</span> Buka Akses Rp{{ number_format(config('svod.price'), 0, ',', '.') }}
          </a>
        @else
          <a class="btn btn--netflix-play" href="{{ route('login') }}">
            Masuk untuk menonton
          </a>
          <a class="btn btn--outline" href="{{ route('register') }}">
            Daftar Akun
          </a>
        @endif

        @auth
        <button type="button" class="btn btn--netflix-secondary js-watchlist-toggle {{ $inWatchlist ? 'is-active' : '' }}"
                data-slug="{{ $film->slug }}"
                title="{{ $inWatchlist ? 'Hapus dari Daftar Saya' : 'Tambah ke Daftar Saya' }}">
          <span aria-hidden="true">{{ $inWatchlist ? '✓' : '＋' }}</span>
          {{ $inWatchlist ? 'Ada di Daftar Saya' : 'Tambah ke Daftar Saya' }}
        </button>
        <button type="button" class="btn btn--outline js-open-report">
          Laporkan / Masukan
        </button>
        @endauth
      </div>

      @if(!$can)
      <p class="film-hero__notice">Akses sekali bayar seumur hidup hanya Rp{{ number_format(config('svod.price'), 0, ',', '.') }}. Tanpa biaya langganan bulanan.</p>
      @endif
    </div>
  </div>
</section>
@endsection

@section('wrapclass', 'wrap--flush')

@section('content')
<div class="film-details-container">
  {{-- Detail Information Section --}}
  <div class="film-specs-grid">
    <div class="spec-item">
      <span class="spec-label">Genre</span>
      <span class="spec-value">{{ $film->genre ?? 'Umum' }}</span>
    </div>
    <div class="spec-item">
      <span class="spec-label">Kualitas Gambar</span>
      <span class="spec-value">{{ $film->quality ?? '4K Ultra HD' }}</span>
    </div>
    <div class="spec-item">
      <span class="spec-label">Format Audio</span>
      <span class="spec-value">Dolby Atmos / Stereo 5.1</span>
    </div>
    <div class="spec-item">
      <span class="spec-label">Klasifikasi Usia</span>
      <span class="spec-value">{{ $film->age_rating ?? '13+' }} — Disarankan dengan bimbingan</span>
    </div>
  </div>

  {{-- Rating & Ulasan Penonton --}}
  <section class="rowbox" id="ulasan-film" style="margin-top: 3rem;">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span class="eyebrow__line"></span> Penilaian Penonton</p>
        <h2>Rating &amp; Ulasan @if(($reviewCount ?? 0) > 0)<span style="color:#f5c518;font-size:1.05rem;margin-left:.4rem;">★ {{ number_format((float) $avgRating, 1) }} ({{ $reviewCount }})</span>@endif</h2>
      </div>
    </div>

    <div class="account-grid" style="align-items:start;">
      <div class="surface-card">
        @auth
          <form method="post" action="{{ route('film.review', $film) }}" class="form-stack">
            @csrf
            <div>
              <span style="display:block;font-size:.86rem;font-weight:600;color:#e5e5e5;margin-bottom:.5rem;">Beri Rating Film Ini <span class="required-mark">*</span></span>
              <div id="star-picker" style="display:flex;gap:.4rem;align-items:center;" role="radiogroup" aria-label="Pilih rating bintang">
                @php $selectedRating = old('rating', $userReview?->rating ?? 0); @endphp
                @for($star = 1; $star <= 5; $star++)
                  <label style="cursor:pointer;display:inline-flex;align-items:center;margin:0;">
                    <input type="radio" name="rating" value="{{ $star }}" {{ (int)$selectedRating === $star ? 'checked' : '' }} required style="position:absolute;opacity:0;width:1px;height:1px;">
                    <span class="js-star-btn" data-val="{{ $star }}" style="font-size:1.75rem;line-height:1;color:{{ $star <= $selectedRating ? '#f5c518' : '#555' }};transition:color .12s,transform .12s;user-select:none;">★</span>
                  </label>
                @endfor
                <span id="star-label" style="margin-left:.5rem;font-size:.82rem;color:#aaa;">{{ $selectedRating ? $selectedRating.' / 5 bintang' : 'Pilih bintang' }}</span>
              </div>
              @error('rating')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror
            </div>
            <label for="rev-comment">Ulasan Anda <span class="field-hint">(opsional)</span>
              <textarea id="rev-comment" name="comment" rows="3" maxlength="600" placeholder="Bagikan pendapatmu tentang film ini...">{{ old('comment', $userReview?->comment) }}</textarea>
              @error('comment')<span class="field-error" style="color:var(--netflix-red);font-size:.8rem;font-weight:600;">{{ $message }}</span>@enderror
            </label>
            <button type="submit" class="btn btn--primary">{{ $userReview ? 'Perbarui Ulasan' : 'Kirim Rating & Ulasan' }}</button>
          </form>
        @else
          <p style="margin:0 0 1rem;color:#bbb;">Masuk ke akun Zeflix untuk memberikan rating dan ulasan film ini.</p>
          <a href="{{ route('login') }}" class="btn btn--primary">Masuk untuk Mengulas</a>
        @endauth
      </div>

      <div class="surface-card" style="display:grid;gap:1rem;">
        @forelse($reviews ?? collect() as $rev)
          <article style="padding-bottom:1rem;border-bottom:1px solid var(--color-border);">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.3rem;">
              <strong style="color:#fff;font-size:.9rem;">{{ $rev->user?->name ?? 'Pengguna Zeflix' }}</strong>
              <span style="color:#f5c518;font-size:.88rem;font-weight:700;">{{ str_repeat('★', $rev->rating) }}<span style="color:#444;">{{ str_repeat('★', 5 - $rev->rating) }}</span></span>
            </div>
            @if($rev->comment)
              <p style="margin:0 0 .35rem;font-size:.88rem;color:#d5d5d5;line-height:1.6;">{!! nl2br(e($rev->comment)) !!}</p>
            @endif
            <span style="font-size:.74rem;color:#777;">{{ $rev->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</span>
          </article>
        @empty
          <p style="margin:0;color:#888;font-size:.9rem;">Belum ada ulasan. Jadilah yang pertama memberi rating untuk film ini!</p>
        @endforelse
      </div>
    </div>
  </section>

  <script>
    (function() {
      const picker = document.getElementById('star-picker');
      const label = document.getElementById('star-label');
      if (!picker) return;
      const stars = picker.querySelectorAll('.js-star-btn');
      function paint(val) {
        stars.forEach(s => {
          s.style.color = parseInt(s.dataset.val, 10) <= val ? '#f5c518' : '#555';
        });
        if (label && val > 0) label.textContent = val + ' / 5 bintang';
      }
      picker.addEventListener('change', function(e) {
        if (e.target.name === 'rating') paint(parseInt(e.target.value, 10));
      });
      stars.forEach(s => {
        s.addEventListener('mouseenter', () => paint(parseInt(s.dataset.val, 10)));
      });
      picker.addEventListener('mouseleave', () => {
        const checked = picker.querySelector('input[name="rating"]:checked');
        paint(checked ? parseInt(checked.value, 10) : 0);
        if (label && !checked) label.textContent = 'Pilih bintang';
      });
    })();
  </script>

  {{-- More Like This (Film Serupa) --}}
  @if(isset($similar) && $similar->count())
  <section class="rowbox" style="margin-top: 3.5rem;">
    <div class="section-heading">
      <div>
        <p class="eyebrow"><span class="eyebrow__line"></span> Rekomendasi</p>
        <h2>Film Serupa</h2>
      </div>
    </div>
    <div class="catalog-grid catalog-grid--similar">
      @foreach($similar as $f)
        @include('partials.card', ['f' => $f])
      @endforeach
    </div>
  </section>
  @endif
</div>
@include('partials.report-modal')
@endsection
