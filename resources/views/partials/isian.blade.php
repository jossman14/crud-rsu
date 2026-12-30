{{-- $nama, $label, $jenis, $nilai, $opsi, $isian (atribut tambahan), $bantuan --}}
@php
    $jenis = $jenis ?? 'text';
    $nilai = old($nama, $nilai ?? '');
    // Data lama bisa bertanggal bebas; jangan sampai hilang karena input date menolaknya.
    if ($jenis === 'date' && $nilai !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $nilai)) {
        $jenis = 'text';
    }
    $salah = $errors->first($nama);
    $atribut = new \Illuminate\View\ComponentAttributeBag(($isian ?? []) + array_filter([
        'id' => $nama,
        'name' => $nama,
        'aria-invalid' => $salah ? 'true' : null,
        'aria-describedby' => trim(($salah ? "$nama-salah " : '').(! empty($bantuan) ? "$nama-bantuan" : '')) ?: null,
    ]));
    $wajib = $wajib ?? true;
@endphp
<div class="isian">
    <label for="{{ $nama }}">{{ $label }}@unless ($wajib) <span class="redup">(boleh kosong)</span>@endunless</label>
    @if (! empty($bantuan))
        <p class="bantuan" id="{{ $nama }}-bantuan">{{ $bantuan }}</p>
    @endif
    @if ($jenis === 'select')
        <select {{ $atribut }} @required($wajib)>
            <option value="">Pilih…</option>
            @foreach ($opsi as $kunci => $teks)
                <option value="{{ $kunci }}" @selected((string) $nilai === (string) $kunci)>{{ $teks }}</option>
            @endforeach
        </select>
    @elseif ($jenis === 'textarea')
        <textarea {{ $atribut }} rows="3" @required($wajib)>{{ $nilai }}</textarea>
    @else
        <input type="{{ $jenis }}" value="{{ $nilai }}" {{ $atribut }} @required($wajib)>
    @endif
    @if ($salah)
        <p class="salah" id="{{ $nama }}-salah">{{ $salah }}</p>
    @endif
</div>
