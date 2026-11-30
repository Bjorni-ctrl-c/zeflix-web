@extends('layout')

@section('title', 'Laporan & Ulasan Film — Zeflix')

@section('content')
<section class="page-intro page-intro--compact">
  <p class="eyebrow"><span class="eyebrow__line"></span> Kontrol Kualitas</p>
  <h1>Laporan &amp; Masukan Penonton</h1>
  <p>Daftar film yang dilaporkan bermasalah (corrupt/error) serta ulasan dari penonton.</p>
</section>

@include('admin.nav')

<section class="surface-card admin-section">
  <div class="card-heading">
    <div>
      <p class="eyebrow"><span class="eyebrow__line"></span> Kotak Masuk</p>
      <h2>Semua Laporan</h2>
    </div>
    <span class="heading-count">{{ $rows->total() }} entri</span>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Film</th>
          <th>Pelapor</th>
          <th>Kategori</th>
          <th>Keterangan</th>
          <th>Status</th>
          <th><span class="sr-only">Tindakan</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse($rows as $rep)
          <tr>
            <td data-label="Waktu" style="white-space: nowrap; font-size: .8rem; color: #888;">
              {{ $rep->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
            </td>
            <td data-label="Film">
              @if($rep->film)
                <strong>{{ $rep->film->title }}</strong>
              @else
                <span style="color:#777;">(Film dihapus)</span>
              @endif
            </td>
            <td data-label="Pelapor">{{ $rep->user?->name ?? 'Anonim' }}</td>
            <td data-label="Kategori">
              <span class="badge {{ $rep->category === 'feedback' ? 'badge--free' : 'badge--premium' }}">{{ $rep->categoryLabel() }}</span>
            </td>
            <td data-label="Keterangan" style="max-width: 340px; color: #ddd;">{{ $rep->message }}</td>
            <td data-label="Status">
              <span class="status-pill {{ $rep->status === 'resolved' ? 'status-pill--active' : 'status-pill--pending' }}">
                {{ $rep->status === 'resolved' ? 'Selesai' : 'Terbuka' }}
              </span>
            </td>
            <td class="table-action">
              @if($rep->film)
                <a class="btn btn--small btn--outline" href="{{ route('admin.films.edit', $rep->film) }}">Ubah Film</a>
              @endif
              @if($rep->status !== 'resolved')
                <form method="post" action="{{ route('admin.reports.resolve', $rep) }}">
                  @csrf @method('PATCH')
                  <button class="btn btn--small btn--primary">Selesai</button>
                </form>
              @endif
              <form method="post" action="{{ route('admin.reports.destroy', $rep) }}" data-confirm="Hapus laporan ini secara permanen?" data-confirm-title="Hapus Laporan?">
                @csrf @method('DELETE')
                <button class="btn btn--small btn--outline">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="table-empty">Belum ada laporan kendala atau ulasan film.</td>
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
