@auth
<div id="js-report-modal" role="dialog" aria-modal="true" aria-labelledby="js-report-title"
     style="display:none;position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,0.82);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:1rem;">
  <div class="surface-card" style="background:#1a1a1a;border:1px solid rgba(229,9,20,0.4);border-radius:12px;padding:1.75rem;width:100%;max-width:460px;box-shadow:0 24px 60px rgba(0,0,0,0.9);">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;">
      <div>
        <p class="eyebrow" style="margin-bottom:.25rem;"><span class="eyebrow__line"></span> Ulasan &amp; Laporan</p>
        <h2 id="js-report-title" style="font-size:1.3rem;margin:0;">Laporkan Kendala / Masukan</h2>
      </div>
      <button type="button" id="js-report-close" class="btn btn--small btn--outline" aria-label="Tutup">✕</button>
    </div>
    <p style="font-size:.86rem;color:#aaa;margin-bottom:1.1rem;">Film: <strong style="color:#fff;">{{ $film->title }}</strong></p>

    <form method="post" action="{{ route('film.report', $film) }}" class="form-stack">
      @csrf
      <label for="rep-category">Kategori
        <select id="rep-category" name="category" required>
          <option value="broken">Video corrupt / tidak bisa diputar</option>
          <option value="audio">Audio tidak sinkron / hilang</option>
          <option value="subtitle">Tampilan / kualitas gambar bermasalah</option>
          <option value="feedback">Ulasan &amp; masukan penonton</option>
        </select>
      </label>
      <label for="rep-message">Keterangan <span class="required-mark">*</span>
        <textarea id="rep-message" name="message" rows="3" minlength="5" maxlength="500" required placeholder="Jelaskan kendala (misal: video macet di menit ke-5) atau ulasan Anda..."></textarea>
        <span class="field-hint">Minimal 5 karakter, maksimal 500 karakter.</span>
      </label>
      <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:.25rem;">
        <button type="button" id="js-report-cancel" class="btn btn--outline">Batal</button>
        <button type="submit" class="btn btn--primary">Kirim Laporan</button>
      </div>
    </form>
  </div>
</div>

<script>
  (function() {
    const modal = document.getElementById('js-report-modal');
    const closeBtn = document.getElementById('js-report-close');
    const cancelBtn = document.getElementById('js-report-cancel');
    function closeModal() {
      if (!modal) return;
      modal.style.display = 'none';
      modal.setAttribute('aria-hidden', 'true');
    }
    document.addEventListener('click', function(e) {
      if (e.target.closest('.js-open-report') && modal) {
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
      }
    });
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });
  })();
</script>
@endauth
