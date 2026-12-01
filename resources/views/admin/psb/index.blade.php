@extends('layouts/layoutMaster')

@section('title', $title . ' Management - Crud App')

@section('vendor-style')
<link rel="stylesheet" href="{{asset('assets/vendor/libs/animate-css/animate.css')}}">
@endsection

@section('page-script')
<script src="{{asset('js/laravel-psb-management.js')}}?v={{ time() }}"></script>
<script src="{{asset('assets/js/ui-modals.js')}}"></script>
<script>
  window.filterBerkas = function(val) {
    var dt = window.dt_psb || $('.datatables-psb').DataTable();
    var idGelombang = $('#id_gelombang').val();
    var baseUrl = window.baseUrl || (document.documentElement.getAttribute('data-base-url') + '/');
    var targetUrl = baseUrl + 'psb_filter/' + idGelombang;
    
    if (val && val !== 'all') {
      targetUrl += (targetUrl.indexOf('?') >= 0 ? '&' : '?') + 'filter_berkas=' + encodeURIComponent(val);
    }
    
    // Langsung reload filter DataTables
    if (dt && dt.ajax) {
      dt.ajax.url(targetUrl).load();
    }

    // Update active highlight card
    $('.stat-filter-card').removeClass('active-card');
    if (val) {
      $('[data-filter="' + val + '"]').addClass('active-card');
    }
  };

  $(document).ready(function () {
    const url = "{!! url('/') !!}";
    $('#gelombang').on('change', function () {
      window.location = url.concat('/psb_filter/', $(this).val());
    });

    $(document).on('click', '.stat-filter-card', function () {
      var filter = $(this).data('filter');
      $('#filter_berkas').val(filter);
      window.filterBerkas(filter);
    });
  });
</script>
@endsection

@section('content')
<!-- {{strtolower($title)}} List Table -->
@include('admin/psb/menu_psb')

<!-- Statistics Cards -->
<div class="row mb-4">
  <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
    <div class="card h-100 stat-filter-card" data-filter="all" role="button" title="Klik untuk menampilkan semua santri">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-primary fw-bold">{{ number_format($totalPendaftar) }}</h4>
            <span class="text-body fw-semibold">Jumlah Pendaftar</span>
          </div>
          <span class="badge bg-label-primary rounded p-2">
            <i class="mdi mdi-account-group-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-muted mt-2 d-block">Semua pendaftar gelombang ini</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
    <div class="card h-100 stat-filter-card" data-filter="lengkap" role="button" title="Klik untuk memfilter berkas lengkap">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-success fw-bold">{{ number_format($berkasLengkap) }}</h4>
            <span class="text-body fw-semibold">Berkas Lengkap</span>
          </div>
          <span class="badge bg-label-success rounded p-2">
            <i class="mdi mdi-file-check-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-success mt-2 d-block">Semua berkas terkumpul (4 berkas)</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
    <div class="card h-100 stat-filter-card" data-filter="belum_lengkap" role="button" title="Klik untuk memfilter berkas belum lengkap">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-warning fw-bold">{{ number_format($berkasBelumLengkap) }}</h4>
            <span class="text-body fw-semibold">Berkas Belum Lengkap</span>
          </div>
          <span class="badge bg-label-warning rounded p-2">
            <i class="mdi mdi-file-clock-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-warning mt-2 d-block">{{ $berkasSebagian }} sebagian &bull; {{ $belumMengumpulkan }} belum ada</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
    <div class="card h-100 stat-filter-card" data-filter="belum" role="button" title="Klik untuk memfilter belum mengumpulkan berkas">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-danger fw-bold">{{ number_format($belumMengumpulkan) }}</h4>
            <span class="text-body fw-semibold">Belum Ada Berkas</span>
          </div>
          <span class="badge bg-label-danger rounded p-2">
            <i class="mdi mdi-file-remove-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-danger mt-2 d-block">Sama sekali belum upload berkas</small>
      </div>
    </div>
  </div>
</div>

<style>
  .stat-filter-card {
    transition: all 0.2s ease-in-out;
    cursor: pointer;
    border: 2px solid transparent;
  }
  .stat-filter-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
  }
  .stat-filter-card.active-card {
    border-color: #666cff !important;
    background-color: rgba(102, 108, 255, 0.04);
  }
</style>

<div class="card">
  <div class="card-header pb-3">
    <div class="row align-items-center g-3">
      <div class="col-md-3">
        <h5 class="card-title mb-0">Daftar Peserta PSB</h5>
      </div>
      <div class="col-md-9">
        <div class="row g-2 justify-content-end align-items-center">
          <div class="col-md-4 col-sm-6">
            <label class="form-label mb-1 small fw-semibold">Pilih Gelombang:</label>
            <select name="gelombang" id="gelombang" class="form-select">
              @foreach($gelombang as $row)
                <option value="{{$row->id}}" {{$row->id == $id ? "selected":""}}>{{$row->nama_gel_long}}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4 col-sm-6">
            <label class="form-label mb-1 small fw-semibold">Filter Pengumpulan Berkas:</label>
            <select name="filter_berkas" id="filter_berkas" class="form-select" onchange="filterBerkas(this.value)">
              <option value="all">Semua Status Berkas</option>
              <option value="sudah">Sudah Mengumpulkan (≥ 1 berkas)</option>
              <option value="lengkap">Berkas Lengkap (Semua Ada)</option>
              <option value="belum_lengkap">Berkas Belum Lengkap</option>
              <option value="sebagian">Berkas Sebagian (Belum Lengkap)</option>
              <option value="belum">Belum Mengumpulkan Sama Sekali</option>
            </select>
          </div>
          <div class="col-md-3 col-sm-12 text-end pt-sm-0 pt-md-3">
            <a href="{{URL::to('/psb_new/export')}}" class="btn btn-info w-100">
              <i class="mdi mdi-file-excel-outline me-1"></i> Export Excel
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="card-datatable table-responsive">

    <textarea name='column' id='my_column' style="display:none">@foreach($indexed as $value) {{$value . "\n"}} @endforeach</textarea>
    <input type="hidden" name="page" id='page' value='psb'>
    <input type="hidden" name="title" id='title' value='Psb'>
    <input type="hidden" name="id_gelombang" id="id_gelombang" value="{{$id}}">
    <a href="{{URL::to('psb/create')}}" class="btn btn-primary" style="margin-left:15px">+ Santri Baru</a>
    <table class="datatables-{{strtolower($title)}} table">
      <thead class="table-light">
        <tr>
          <th></th>
          <th>Id</th>
          <th>Nama</th>
          <th>TTL</th>
          <th>No. WA</th>
          <th>JK</th>
          <th>Daftar</th>
          <th>Uk. Baju</th>
          <th>Berkas</th>
          <th>Valid</th>
          {{-- <th>Verifikasi</th>
          <th>Ujian</th>
          <th>Diterima</th> --}}
          <th></th>
        </tr>
      </thead>
    </table>
    <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form action="{{url('psb/resend_wa')}}" method="POST" id="formWa">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title" id="exampleModalLabel">Kirim Pesan WhatsApp</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="id" value="" id="id">
              <div class="row g-3">
                <div class="col-md-12 mt-2">
                  <div class="form-floating form-floating-outline">
                    <input type="text" name="no_telp" id="no_telp" class="form-control" placeholder="No. Telp / WA">
                    <label for="no_telp">No. Telp</label>
                  </div>
                </div>
                <div class="col-md-12 mt-2">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted">Isi pesan diambil dari Template Pesan WA.</small>
                    <a href="{{ url('psb_new/template_pesan') }}" class="btn btn-xs btn-outline-primary">
                      <i class="mdi mdi-pencil-outline me-1"></i> Ubah Template Pesan
                    </a>
                  </div>
                  <div class="form-floating form-floating-outline">
                    <textarea class="form-control" name="pesan" id="pesan" placeholder="Pesan WA" style="height: 240px"></textarea>
                    <label for="pesan">Pesan WA</label>
                  </div>
                </div>
              </div>

            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary">Send WA</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
