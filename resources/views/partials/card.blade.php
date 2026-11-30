@php
$posterUrl = $f->posterImageUrl();
$isInWatchlist = in_array($f->id, $watchlistIds ?? []);
$matchRate = $f->match_rate ?? 95;
$ageRating = $f->age_rating ?? '13+';
$quality = $f->quality ?? 'HD';
$canWatch = $f->canBeWatchedBy(auth()->user());
$progressPercent = isset($progress) ? $progress->progress_percent : ($f->watchProgresses->firstWhere('user_id', auth()->id())->progress_percent ?? null);
@endphp
<div class="film-card" data-film-slug="{{ $f->slug }}" data-film-id="{{ $f->id }}">
  <div class="film-card__poster js-quick-view" data-slug="{{ $f->slug }}" role="button" tabindex="0" @if($posterUrl) style="background-image:url('{{ $posterUrl }}'); cursor:pointer;" @else style="cursor:pointer;" @endif>
    {{-- Full card clickable link --}}
    <a class="film-card__link js-quick-view" href="{{ route('film', $f) }}" data-slug="{{ $f->slug }}" aria-label="Lihat {{ $f->title }}"></a>

    @if(!$posterUrl)
      <span class="film-card__monogram" aria-hidden="true">ZF</span>
    @endif

    <span class="badge {{ $f->access === 'free' ? 'badge--free' : 'badge--premium' }}">
      {{ $f->access === 'free' ? 'Gratis' : 'Premium' }}
    </span>

    @if(!$canWatch)
    <div class="film-card__lock" title="Berlangganan untuk menonton">
      <span aria-hidden="true">P</span>
    </div>
    @endif

    {{-- Netflix Card Hover Quick Actions --}}
    <div class="film-card__overlay js-quick-view" data-slug="{{ $f->slug }}">
      <div class="film-card__actions">
        @if($canWatch)
        <a class="film-card__btn film-card__btn--play" href="{{ route('watch', $f) }}" title="Putar Film" aria-label="Putar {{ $f->title }}">
          <span aria-hidden="true">▶</span>
        </a>
        @else
        <a class="film-card__btn film-card__btn--play" href="{{ route('checkout.page') }}" title="Berlangganan" aria-label="Berlangganan untuk menonton {{ $f->title }}">
          <span aria-hidden="true">&#9655;</span>
        </a>
        @endif

        @auth
        <button type="button" class="film-card__btn film-card__btn--list js-watchlist-toggle {{ $isInWatchlist ? 'is-active' : '' }}"
                data-slug="{{ $f->slug }}"
                title="{{ $isInWatchlist ? 'Hapus dari Daftar Saya' : 'Tambah ke Daftar Saya' }}"
                aria-label="{{ $isInWatchlist ? 'Hapus dari Daftar Saya' : 'Tambah ke Daftar Saya' }}">
          <span aria-hidden="true">{{ $isInWatchlist ? '✓' : '＋' }}</span>
        </button>
        @endauth

        <button type="button" class="film-card__btn film-card__btn--info js-quick-view"
                data-slug="{{ $f->slug }}"
                title="Info Cepat"
                aria-label="Info cepat {{ $f->title }}">
          <span aria-hidden="true">ℹ</span>
        </button>
      </div>

      <div class="film-card__hover-meta">
        <span class="age-badge">{{ $ageRating }}</span>
        <span class="quality-badge">{{ $quality }}</span>
      </div>
    </div>

    @if($progressPercent !== null && $progressPercent > 0)
    <div class="film-card__progress-track" title="Ditonton {{ $progressPercent }}%">
      <div class="film-card__progress-bar" style="width: {{ $progressPercent }}%"></div>
    </div>
    @endif
  </div>

  <div class="film-card__info">
    <a class="film-card__title js-quick-view" href="{{ route('film', $f) }}" data-slug="{{ $f->slug }}">{{ $f->title }}</a>
    @if($f->genreNames())
    <div class="film-card__meta">
      <span class="film-card__genre" title="{{ $f->genreNames() }}">{{ $f->genreNames() }}</span>
    </div>
    @endif
    @if(($f->reviews_count ?? 0) > 0 || $f->formattedDuration(true))
    <div class="film-card__submeta">
      @if(($f->reviews_count ?? 0) > 0)
      <span style="color:#f5c518;font-weight:700;">★ {{ number_format((float) ($f->reviews_avg_rating ?? 0), 1) }}</span>
      @endif
      @if(($f->reviews_count ?? 0) > 0 && $f->formattedDuration(true))
      <span aria-hidden="true">·</span>
      @endif
      @if($f->formattedDuration(true))
      <span>{{ $f->formattedDuration(true) }}</span>
      @endif
    </div>
    @endif
  </div>
</div>
