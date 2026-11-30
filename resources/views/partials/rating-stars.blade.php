@php
  $rVal = max(0, min(5, (float) ($rating ?? 0)));
  $rPct = round(($rVal / 5) * 100, 1);
@endphp
<span style="display:inline-flex;align-items:center;gap:.35rem;vertical-align:middle;" title="Rata-rata {{ number_format($rVal, 1) }} dari 5 bintang">
  <span style="position:relative;display:inline-block;line-height:1;letter-spacing:1px;color:#444;" aria-hidden="true">
    ★★★★★
    <span style="position:absolute;left:0;top:0;overflow:hidden;white-space:nowrap;width:{{ $rPct }}%;color:#f5c518;">★★★★★</span>
  </span>
  <span style="color:#f5c518;font-weight:700;">{{ number_format($rVal, 1) }}</span>
  @if(isset($count))
    <span style="color:#bbb;font-weight:400;">({{ $count }}{{ !empty($suffix) ? ' '.$suffix : '' }})</span>
  @endif
</span>
