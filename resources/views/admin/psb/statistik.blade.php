@extends('layouts/layoutMaster')

@section('title', $title . ' - PSB')

@section('vendor-style')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}" />
@endsection

@section('vendor-script')
<script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
@endsection

@section('content')
@include('admin/psb/menu_psb')

<!-- Header & Filter Gelombang -->
<div class="card mb-4">
  <div class="card-body py-3">
    <div class="row align-items-center g-3">
      <div class="col-md-6">
        <h5 class="mb-1 fw-bold">
          <i class="mdi mdi-chart-areaspline text-primary me-1"></i> Statistik Pendaftaran Santri Baru (PSB)
        </h5>
        <small class="text-muted">Ringkasan visual data pendaftar, sumber informasi, pembayaran, berkas, wilayah, dan demografi.</small>
      </div>
      <div class="col-md-6">
        <div class="d-flex justify-content-md-end align-items-center gap-2">
          <label for="filter_gelombang_statistik" class="form-label mb-0 fw-semibold text-nowrap">Filter Gelombang:</label>
          <select id="filter_gelombang_statistik" class="form-select" style="max-width: 360px;" onchange="window.location = '{{ url('psb_new/statistik') }}/' + this.value">
            <option value="all" {{ $selectedGelombang === 'all' ? 'selected' : '' }}>Semua Gelombang (Keseluruhan)</option>
            @foreach($gelombangList as $g)
              <option value="{{ $g->id }}" {{ (string)$selectedGelombang === (string)$g->id ? 'selected' : '' }}>
                {{ $g->nama_gel_long }}
              </option>
            @endforeach
          </select>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- 4 KPI Summary Cards -->
<div class="row g-4 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <span class="text-muted small fw-semibold">Total Pendaftar</span>
            <h3 class="mb-0 mt-1 fw-bold text-primary">{{ number_format($totalPendaftar) }}</h3>
          </div>
          <span class="badge bg-label-primary rounded p-2">
            <i class="mdi mdi-account-group-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-muted mt-2 d-block">
          L: <strong>{{ $lakiLaki }}</strong> &bull; P: <strong>{{ $perempuan }}</strong>
        </small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <span class="text-muted small fw-semibold">Pembayaran Valid</span>
            <h3 class="mb-0 mt-1 fw-bold text-success">{{ number_format($sudahValidasi) }}</h3>
          </div>
          <span class="badge bg-label-success rounded p-2">
            <i class="mdi mdi-check-decagram-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-muted mt-2 d-block">
          Diproses: <strong>{{ $menungguValidasi }}</strong> &bull; Belum: <strong>{{ $belumBayar }}</strong>
        </small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <span class="text-muted small fw-semibold">Berkas Lengkap</span>
            <h3 class="mb-0 mt-1 fw-bold text-info">{{ number_format($berkasLengkap) }}</h3>
          </div>
          <span class="badge bg-label-info rounded p-2">
            <i class="mdi mdi-file-check-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-muted mt-2 d-block">
          Sebagian: <strong>{{ $berkasSebagian }}</strong> &bull; Belum: <strong>{{ $belumBerkas }}</strong>
        </small>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <span class="text-muted small fw-semibold">Punya Saudara di Pondok</span>
            <h3 class="mb-0 mt-1 fw-bold text-warning">{{ number_format($saudaraAktif + $saudaraAlumni) }}</h3>
          </div>
          <span class="badge bg-label-warning rounded p-2">
            <i class="mdi mdi-home-heart mdi-24px"></i>
          </span>
        </div>
        <small class="text-muted mt-2 d-block">
          Aktif: <strong>{{ $saudaraAktif }}</strong> &bull; Alumni: <strong>{{ $saudaraAlumni }}</strong>
        </small>
      </div>
    </div>
  </div>
</div>

<!-- Row 1: Tren Pendaftar per Tanggal & Sumber Informasi Pendaftaran -->
<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h5 class="card-title mb-0">Tren Jumlah Pendaftar per Tanggal</h5>
          <small class="text-muted">Grafik pendaftaran harian berdasarkan tanggal daftar</small>
        </div>
        <span class="badge bg-label-primary">{{ count($tanggalLabels) }} Hari Aktif</span>
      </div>
      <div class="card-body">
        @if(count($tanggalLabels) > 0)
          <div id="chartPendaftarTanggal"></div>
        @else
          <div class="text-center py-5 text-muted">Belum ada data pendaftar pada gelombang ini.</div>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Sumber Informasi Pendaftaran</h5>
        <small class="text-muted">Mendapatkan info pendaftaran PPATQ-RF dari mana?</small>
      </div>
      <div class="card-body">
        <div id="chartSumberInformasi"></div>
        @if(count($sumberLainnyaList) > 0)
          <div class="mt-3 pt-2 border-top">
            <small class="fw-bold text-muted d-block mb-1">Rincian Sumber "Lainnya":</small>
            <div class="d-flex flex-wrap gap-1">
              @foreach($sumberLainnyaList as $ket)
                <span class="badge bg-label-secondary">{{ $ket->sumber_informasi_keterangan }} ({{ $ket->total }})</span>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </div>
  </div>
</div>

<!-- Row 2: Pembayaran, Berkas, Gender & Saudara Kandung -->
<div class="row g-4 mb-4">
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Status Pembayaran</h5>
        <small class="text-muted">Validasi bukti transfer pendaftaran</small>
      </div>
      <div class="card-body">
        <div id="chartPembayaran"></div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Kelengkapan Berkas</h5>
        <small class="text-muted">KK, KTP, Rapor, dan Foto</small>
      </div>
      <div class="card-body">
        <div id="chartBerkas"></div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Jenis Kelamin & Saudara di Pondok</h5>
        <small class="text-muted">Komposisi santri & keterkaitan saudara</small>
      </div>
      <div class="card-body">
        <div id="chartGender" class="mb-3"></div>
        <div class="pt-2 border-top">
          <div class="d-flex justify-content-between small mb-1">
            <span>Tidak Ada Saudara di Pondok</span>
            <strong>{{ $saudaraTidakAda }}</strong>
          </div>
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-success">Ada Saudara Santri Aktif</span>
            <strong class="text-success">{{ $saudaraAktif }}</strong>
          </div>
          <div class="d-flex justify-content-between small">
            <span class="text-warning">Ada Saudara Alumni</span>
            <strong class="text-warning">{{ $saudaraAlumni }}</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Row 3: Top Kota/Kabupaten & Provinsi -->
<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Top 10 Kota / Kabupaten Asal</h5>
        <small class="text-muted">Sebaran wilayah asal calon santri terbanyak</small>
      </div>
      <div class="card-body">
        @if(count($topKota) > 0)
          <div id="chartTopKota"></div>
        @else
          <div class="text-center py-5 text-muted">Belum ada data kota/kabupaten.</div>
        @endif
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Top 10 Provinsi Asal</h5>
        <small class="text-muted">Sebaran provinsi asal calon santri terbanyak</small>
      </div>
      <div class="card-body">
        @if(count($topProvinsi) > 0)
          <div id="chartTopProvinsi"></div>
        @else
          <div class="text-center py-5 text-muted">Belum ada data provinsi.</div>
        @endif
      </div>
    </div>
  </div>
</div>

<!-- Row 4: Asal Jenjang Sekolah & Sebaran Usia -->
<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Asal Jenjang Sekolah</h5>
        <small class="text-muted">Distribusi jenjang pendidikan sebelumnya (TK / RA / SD-MI)</small>
      </div>
      <div class="card-body">
        <div id="chartJenjang"></div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Sebaran Usia Calon Santri</h5>
        <small class="text-muted">Distribusi usia berdasarkan tanggal lahir</small>
      </div>
      <div class="card-body">
        <div id="chartUsia"></div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // 1. Tren Pendaftar Per Tanggal (Area Chart)
  @if(count($tanggalLabels) > 0)
  new ApexCharts(document.querySelector('#chartPendaftarTanggal'), {
    chart: {
      type: 'area',
      height: 310,
      toolbar: { show: true }
    },
    series: [{
      name: 'Jumlah Pendaftar',
      data: @json($tanggalCounts)
    }],
    xaxis: {
      categories: @json($tanggalLabels),
      labels: { rotate: -30 }
    },
    yaxis: {
      allowDecimals: false,
      title: { text: 'Jumlah Santri' }
    },
    colors: ['#666cff'],
    stroke: { curve: 'smooth', width: 3 },
    fill: {
      type: 'gradient',
      gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.05 }
    },
    dataLabels: { enabled: false },
    tooltip: {
      y: { formatter: val => val + ' santri' }
    }
  }).render();
  @endif

  // 2. Sumber Informasi Pendaftaran (Donut Chart)
  new ApexCharts(document.querySelector('#chartSumberInformasi'), {
    chart: {
      type: 'donut',
      height: 300
    },
    series: @json(array_values($sumberCounts)),
    labels: @json(array_keys($sumberCounts)),
    colors: ['#10b981', '#3b82f6', '#6366f1', '#f59e0b', '#8b5cf6', '#cbd5e1'],
    legend: { position: 'bottom', fontSize: '12px' },
    dataLabels: {
      enabled: true,
      formatter: function (val) {
        return Math.round(val) + '%';
      }
    },
    plotOptions: {
      pie: {
        donut: {
          size: '62%',
          labels: {
            show: true,
            total: {
              show: true,
              label: 'Total',
              formatter: () => '{{ $totalPendaftar }}'
            }
          }
        }
      }
    }
  }).render();

  // 3. Status Pembayaran (Donut Chart)
  new ApexCharts(document.querySelector('#chartPembayaran'), {
    chart: { type: 'donut', height: 270 },
    series: [{{ $sudahValidasi }}, {{ $menungguValidasi }}, {{ $belumBayar }}],
    labels: ['Valid / Diterima', 'Diproses / Menunggu', 'Belum Bayar'],
    colors: ['#28c76f', '#ff9f43', '#ea5455'],
    legend: { position: 'bottom' },
    plotOptions: { pie: { donut: { size: '60%' } } }
  }).render();

  // 4. Kelengkapan Berkas (Donut Chart)
  new ApexCharts(document.querySelector('#chartBerkas'), {
    chart: { type: 'donut', height: 270 },
    series: [{{ $berkasLengkap }}, {{ $berkasSebagian }}, {{ $belumBerkas }}],
    labels: ['Lengkap (4/4)', 'Sebagian (1-3)', 'Belum Ada'],
    colors: ['#00cfe8', '#ff9f43', '#ea5455'],
    legend: { position: 'bottom' },
    plotOptions: { pie: { donut: { size: '60%' } } }
  }).render();

  // 5. Jenis Kelamin (Pie / Donut Chart)
  new ApexCharts(document.querySelector('#chartGender'), {
    chart: { type: 'donut', height: 210 },
    series: [{{ $lakiLaki }}, {{ $perempuan }}],
    labels: ['Laki-laki', 'Perempuan'],
    colors: ['#666cff', '#e83e8c'],
    legend: { position: 'bottom' },
    plotOptions: { pie: { donut: { size: '58%' } } }
  }).render();

  // 6. Top 10 Kota / Kabupaten
  @if(count($topKota) > 0)
  new ApexCharts(document.querySelector('#chartTopKota'), {
    chart: { type: 'bar', height: 320, toolbar: { show: false } },
    plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '65%' } },
    series: [{ name: 'Pendaftar', data: @json($topKota->pluck('total')->values()) }],
    xaxis: { categories: @json($topKota->pluck('nama')->values()), allowDecimals: false },
    colors: ['#00cfe8'],
    dataLabels: { enabled: true }
  }).render();
  @endif

  // 7. Top 10 Provinsi
  @if(count($topProvinsi) > 0)
  new ApexCharts(document.querySelector('#chartTopProvinsi'), {
    chart: { type: 'bar', height: 320, toolbar: { show: false } },
    plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '65%' } },
    series: [{ name: 'Pendaftar', data: @json($topProvinsi->pluck('total')->values()) }],
    xaxis: { categories: @json($topProvinsi->pluck('nama')->values()), allowDecimals: false },
    colors: ['#7367f0'],
    dataLabels: { enabled: true }
  }).render();
  @endif

  // 8. Asal Jenjang Sekolah
  new ApexCharts(document.querySelector('#chartJenjang'), {
    chart: { type: 'bar', height: 280, toolbar: { show: false } },
    plotOptions: { bar: { distributed: true, borderRadius: 6, columnWidth: '45%' } },
    series: [{ name: 'Jumlah Santri', data: @json(array_values($jenjangCounts)) }],
    xaxis: { categories: @json(array_keys($jenjangCounts)) },
    colors: ['#28c76f', '#00cfe8', '#7367f0', '#a8aaae'],
    legend: { show: false },
    dataLabels: { enabled: true }
  }).render();

  // 9. Sebaran Usia
  new ApexCharts(document.querySelector('#chartUsia'), {
    chart: { type: 'bar', height: 280, toolbar: { show: false } },
    plotOptions: { bar: { borderRadius: 6, columnWidth: '50%' } },
    series: [{ name: 'Jumlah Santri', data: @json(array_values($usiaBuckets)) }],
    xaxis: { categories: @json(array_keys($usiaBuckets)) },
    colors: ['#ff9f43'],
    dataLabels: { enabled: true }
  }).render();
});
</script>
@endsection
