@extends('layouts.simpul')

@section('content')
<section id="page-promo-pusat">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:20px;">
        <div>
            <h1 class="page-h1">Voucher Promo Pusat</h1>
            <p class="page-sub" style="margin-bottom:0 !important;">Kelola kode voucher promo, aturan potongan, dan status aktif promo seluruh cabang.</p>
        </div>
    </div>

    @if(session('sukses'))
        <div style="margin-bottom:16px; padding:12px 16px; border-radius:9px; background:#ECFDF5; border:1px solid #A7F3D0; color:#047857; font-size:12.5px; font-weight:600;">
            &#10003; {{ session('sukses') }}
        </div>
    @endif

    @if($errors->any())
        <div style="margin-bottom:16px; padding:12px 16px; border-radius:9px; background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; font-size:12.5px; font-weight:500;">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="card" style="padding: 20px 22px; margin-bottom: 18px;">
        <div class="card-header" style="padding:0 0 14px 0; border-bottom:1px solid #F4F4F5; margin-bottom:16px;">
            <div>
                <div class="card-title">Buat Voucher Promo Pusat</div>
                <div class="card-sub">Atur kode voucher, jenis potongan (persen 1–100% atau nominal positif), dan masa berlaku untuk cabang.</div>
            </div>
        </div>

        <form id="formBuatPromo" action="{{ route('pusat.promo.store') }}" method="POST">
            @csrf
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:12px;">
                <div>
                    <label for="kode_promo" style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Kode Voucher</label>
                    <input id="kode_promo" type="text" name="kode_promo" class="input" style="width:100%; text-transform:uppercase;" placeholder="Contoh: SIMPUL20" maxlength="50" value="{{ old('kode_promo') }}" required>
                </div>
                <div>
                    <label for="jenis_potongan" style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Jenis Potongan</label>
                    <select id="jenis_potongan" name="jenis_potongan" class="select" style="width:100%;" required>
                        <option value="persen" {{ old('jenis_potongan', 'persen') === 'persen' ? 'selected' : '' }}>Persen (%)</option>
                        <option value="nominal" {{ old('jenis_potongan') === 'nominal' ? 'selected' : '' }}>Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label id="label_nilai_promo" for="nilai_promo" style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Nilai Potongan (1–100%)</label>
                    <input id="nilai_promo" type="number" name="nilai" class="input" style="width:100%;" min="1" max="100" step="1" value="{{ old('nilai') }}" required>
                    <small id="hint_nilai_promo" style="display:block; margin-top:4px; font-size:11px; color:#71717A;"></small>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1.5fr 1fr 1fr; gap:12px; margin-bottom:16px;">
                <div>
                    <label for="deskripsi_promo" style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Deskripsi Promo</label>
                    <input id="deskripsi_promo" type="text" name="deskripsi" class="input" style="width:100%;" placeholder="Deskripsi singkat voucher promo" maxlength="255" value="{{ old('deskripsi') }}" required>
                </div>
                <div>
                    <label for="tgl_mulai" style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Tanggal Mulai</label>
                    <input id="tgl_mulai" type="date" name="tgl_mulai" class="input" style="width:100%;" value="{{ old('tgl_mulai', now()->toDateString()) }}">
                </div>
                <div>
                    <label for="tgl_selesai" style="display:block; font-size:11.5px; font-weight:600; color:#27272A; margin-bottom:5px;">Tanggal Selesai</label>
                    <input id="tgl_selesai" type="date" name="tgl_selesai" class="input" style="width:100%;" value="{{ old('tgl_selesai', now()->addDays(30)->toDateString()) }}">
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end;">
                <button type="submit" class="btn btn-primary" style="background:#2563EB; border-color:#2563EB; font-weight:600;">
                    + Buat Voucher Promo
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Daftar Kode Promo Pusat</div>
                <div class="card-sub">Kelola kode voucher promo dan nonaktifkan promo yang sudah tidak berlaku.</div>
            </div>
            <span style="font-size:12px; color:#71717A; font-weight:500;">{{ ($promo ?? collect())->count() }} promo</span>
        </div>

        <div class="table-wrap">
            <table class="simpul-table">
                <thead>
                    <tr>
                        <th>Kode Promo</th>
                        <th>Deskripsi</th>
                        <th>Potongan</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($promo ?? collect()) as $pr)
                    @php
                        $isAktif = ($pr->status ?? 'aktif') === 'aktif';
                        $nilaiFmt = $pr->jenis_potongan === 'persen'
                            ? rtrim(rtrim(number_format((float) $pr->nilai, 2, ',', '.'), '0'), ',') . '%'
                            : 'Rp' . number_format((float) $pr->nilai, 0, ',', '.');
                    @endphp
                    <tr>
                        <td class="text-center"><strong style="color:#2563EB;">{{ $pr->kode_promo }}</strong></td>
                        <td>{{ $pr->deskripsi ?? '-' }}</td>
                        <td class="num-col"><strong>{{ $nilaiFmt }}</strong></td>
                        <td class="text-center" style="font-size:12px; color:#52525B;">
                            {{ $pr->tgl_mulai ? \Carbon\Carbon::parse($pr->tgl_mulai)->format('d M Y') : '—' }}
                            &ndash;
                            {{ $pr->tgl_selesai ? \Carbon\Carbon::parse($pr->tgl_selesai)->format('d M Y') : '—' }}
                        </td>
                        <td class="text-center">
                            @if($isAktif)
                                <span class="badge badge-green">Aktif</span>
                            @else
                                <span class="badge badge-gray">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <form action="{{ route('pusat.promo.toggle', $pr->id_promo) }}" method="POST" style="margin:0; display:inline;">
                                @csrf
                                @if($isAktif)
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:#B91C1C; border-color:#FECACA;">
                                        Nonaktifkan
                                    </button>
                                @else
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:#047857; border-color:#A7F3D0;">
                                        Aktifkan
                                    </button>
                                @endif
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center; color:#71717A;">Belum ada kode voucher promo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function () {
        const jenisEl = document.getElementById('jenis_potongan');
        const nilaiEl = document.getElementById('nilai_promo');
        const labelEl = document.getElementById('label_nilai_promo');
        const hintEl = document.getElementById('hint_nilai_promo');
        const formEl = document.getElementById('formBuatPromo');

        function sinkronAturanNilai() {
            if (!jenisEl || !nilaiEl) return;
            const isPersen = jenisEl.value === 'persen';

            nilaiEl.min = '1';
            if (isPersen) {
                nilaiEl.max = '100';
                nilaiEl.step = '1';
                if (labelEl) labelEl.textContent = 'Nilai Potongan (1–100%)';
            } else {
                nilaiEl.removeAttribute('max');
                nilaiEl.step = 'any';
                if (labelEl) labelEl.textContent = 'Nilai Potongan (Rp)';
            }

            sanitasiNilaiInput();
        }

        function sanitasiNilaiInput() {
            if (!jenisEl || !nilaiEl) return;
            const raw = String(nilaiEl.value ?? '').trim();
            if (raw === '') return;

            let num = Number(raw);
            if (Number.isNaN(num)) {
                nilaiEl.value = '';
                return;
            }

            if (num < 1) {
                num = 1;
            }

            if (jenisEl.value === 'persen') {
                num = Math.round(num);
                if (num > 100) num = 100;
                if (num < 1) num = 1;
            }

            nilaiEl.value = String(num);
        }

        if (jenisEl) jenisEl.addEventListener('change', sinkronAturanNilai);
        if (nilaiEl) {
            nilaiEl.addEventListener('input', function () {
                if (String(this.value).includes('-')) {
                    this.value = String(this.value).replace(/-/g, '');
                }
                if (jenisEl && jenisEl.value === 'persen') {
                    const num = Number(this.value);
                    if (!Number.isNaN(num) && num > 100) {
                        this.value = '100';
                    }
                }
            });
            nilaiEl.addEventListener('change', sanitasiNilaiInput);
            nilaiEl.addEventListener('blur', sanitasiNilaiInput);
        }

        if (formEl) {
            formEl.addEventListener('submit', function (e) {
                sanitasiNilaiInput();
                const num = Number(nilaiEl.value);
                if (!num || num < 1) {
                    e.preventDefault();
                    nilaiEl.focus();
                    return;
                }
                if (jenisEl.value === 'persen' && num > 100) {
                    e.preventDefault();
                    nilaiEl.value = '100';
                    nilaiEl.focus();
                }
            });
        }

        sinkronAturanNilai();
    })();
    </script>
</section>
@endsection