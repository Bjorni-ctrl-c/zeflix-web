{{-- Rating & Ulasan Penonton --}}
<section class="rowbox" id="ulasan-film" style="margin-top: 3rem;">
  <div class="section-heading">
    <div>
      <p class="eyebrow"><span class="eyebrow__line"></span> Penilaian Penonton</p>
      <h2>Rating &amp; Ulasan @if(($reviewCount ?? 0) > 0)<span style="font-size:1.05rem;margin-left:.4rem;">@include('partials.rating-stars', ['rating' => $avgRating, 'count' => $reviewCount])</span>@endif</h2>
    </div>
  </div>

  <div class="account-grid" style="align-items:start;">
    <div class="surface-card">
      @auth
        <form method="post" action="{{ route('film.review', $film) }}" class="form-stack" id="review-form" novalidate>
          @csrf
          <div>
            <span style="display:block;font-size:.86rem;font-weight:600;color:#e5e5e5;margin-bottom:.5rem;">Beri Rating Film Ini <span class="required-mark">*</span></span>
            <div id="star-picker" style="display:flex;gap:.4rem;align-items:center;" role="radiogroup" aria-label="Pilih rating bintang">
              @php $selectedRating = old('rating', $userReview?->rating ?? 0); @endphp
              @for($star = 1; $star <= 5; $star++)
                <label style="cursor:pointer;display:inline-flex;align-items:center;margin:0;">
                  <input type="radio" name="rating" value="{{ $star }}" {{ (int)$selectedRating === $star ? 'checked' : '' }} style="position:absolute;opacity:0;width:1px;height:1px;">
                  <span class="js-star-btn" data-val="{{ $star }}" style="font-size:1.75rem;line-height:1;color:{{ $star <= $selectedRating ? '#f5c518' : '#555' }};transition:color .12s,transform .12s;user-select:none;">★</span>
                </label>
              @endfor
              <span id="star-label" style="margin-left:.5rem;font-size:.82rem;color:#aaa;">{{ $selectedRating ? $selectedRating.' / 5 bintang' : 'Pilih bintang' }}</span>
            </div>
            <span id="star-client-err" style="display:none;color:var(--netflix-red);font-size:.8rem;font-weight:600;margin-top:.35rem;">Pilih rating bintang 1 sampai 5 terlebih dahulu.</span>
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
      <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--color-border);padding-bottom:.65rem;">
        <strong style="font-size:.92rem;color:#fff;">Akun yang Memberi Rating &amp; Ulasan</strong>
        <span style="font-size:.78rem;color:#888;">{{ $reviewCount ?? 0 }} akun</span>
      </div>
      @forelse($reviews ?? collect() as $rev)
        <article style="padding-bottom:1rem;border-bottom:1px solid var(--color-border);">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:.65rem;margin-bottom:.35rem;">
            <div style="display:flex;align-items:center;gap:.55rem;">
              <span class="avatar-sm" style="width:26px;height:26px;font-size:.74rem;">{{ strtoupper(substr($rev->user?->name ?? 'P', 0, 1)) }}</span>
              <strong style="color:#fff;font-size:.9rem;">{{ $rev->user?->name ?? 'Pengguna Zeflix' }}</strong>
            </div>
            <span style="color:#f5c518;font-size:.88rem;font-weight:700;">{{ str_repeat('★', $rev->rating) }}<span style="color:#444;">{{ str_repeat('★', 5 - $rev->rating) }}</span></span>
          </div>
          @if($rev->comment)
            <p style="margin:0 0 .35rem;font-size:.88rem;color:#d5d5d5;line-height:1.6;">{!! nl2br(e($rev->comment)) !!}</p>
          @else
            <p style="margin:0 0 .35rem;font-size:.8rem;color:#777;font-style:italic;">Memberi rating {{ $rev->rating }}/5 bintang</p>
          @endif
          <span style="font-size:.74rem;color:#777;">{{ $rev->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</span>
        </article>
      @empty
        <p style="margin:0;color:#888;font-size:.9rem;">Belum ada akun yang memberi rating. Jadilah yang pertama!</p>
      @endforelse
    </div>
  </div>
</section>

<script>
  (function() {
    const picker = document.getElementById('star-picker');
    const label = document.getElementById('star-label');
    const errEl = document.getElementById('star-client-err');
    const form = document.getElementById('review-form');
    if (!picker) return;
    const stars = picker.querySelectorAll('.js-star-btn');
    function paint(val) {
      stars.forEach(s => {
        s.style.color = parseInt(s.dataset.val, 10) <= val ? '#f5c518' : '#555';
      });
      if (label && val > 0) label.textContent = val + ' / 5 bintang';
    }
    picker.addEventListener('change', function(e) {
      if (e.target.name === 'rating') {
        paint(parseInt(e.target.value, 10));
        if (errEl) errEl.style.display = 'none';
      }
    });
    if (form) {
      form.addEventListener('submit', function(e) {
        if (!picker.querySelector('input[name="rating"]:checked')) {
          e.preventDefault();
          if (errEl) errEl.style.display = 'block';
        }
      });
    }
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
