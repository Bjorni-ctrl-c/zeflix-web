@extends('layout')

@section('title', 'Kelola Ulasan & Rating — Zeflix')

@section('content')
<section class="page-intro page-intro--compact">
  <p class="eyebrow"><span class="eyebrow__line"></span> Moderasi Konten</p>
  <h1>Ulasan &amp; Rating Penonton</h1>
  <p>Ubah atau hapus ulasan dan rating bintang yang dikirim oleh penonton.</p>
</section>

@include('admin.nav')

<section class="surface-card admin-section">
  <div class="card-heading">
    <div>
      <p class="eyebrow"><span class="eyebrow__line"></span> Daftar Ulasan</p>
      <h2>Semua Rating &amp; Ulasan</h2>
    </div>
    <span class="heading-count">{{ $rows->total() }} entri</span>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Film</th>
          <th>Penonton</th>
          <th>Rating &amp; Ulasan</th>
          <th><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse($rows as $rev)
          <tr>
            <td data-label="Waktu" style="white-space: nowrap; font-size: .8rem; color: #888;">
              {{ $rev->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
            </td>
            <td data-label="Film">
              @if($rev->film)
                <strong>{{ $rev->film->title }}</strong>
              @else
                <span style="color:#777;">(Film dihapus)</span>
              @endif
            </td>
            <td data-label="Penonton">{{ $rev->user?->name ?? 'Anonim' }}</td>
            <td data-label="Rating & Ulasan">
              <form method="post" action="{{ route('admin.reviews.update', $rev) }}" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;width:100%;">
                @csrf @method('PUT')
                <select name="rating" style="width:auto;min-width:85px;min-height:38px;padding:.3rem .6rem;" aria-label="Rating">
                  @for($s = 5; $s >= 1; $s--)
                    <option value="{{ $s }}" @selected((int)$rev->rating === $s)>{{ $s }} ★</option>
                  @endfor
                </select>
                <input type="text" name="comment" value="{{ $rev->comment }}" maxlength="600" placeholder="Tanpa komentar" style="flex:1;min-width:0;min-height:38px;padding:.35rem .65rem;">
                <button type="submit" class="btn btn--small btn--outline">Simpan</button>
              </form>
            </td>
            <td class="table-action">
              <form method="post" action="{{ route('admin.reviews.destroy', $rev) }}" data-confirm="Hapus ulasan dari '{{ $rev->user?->name ?? 'Anonim' }}'?" data-confirm-title="Hapus Ulasan?">
                @csrf @method('DELETE')
                <button class="btn btn--small btn--outline">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="table-empty">Belum ada rating atau ulasan penonton.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($rows->hasPages())
    <div class="pagination-wrap">{{ $rows->links() }}</div>
  @endif
</section>
@endsection
