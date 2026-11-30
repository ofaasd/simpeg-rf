@extends('layouts/layoutMaster')

@section('title', $title . ' Management - Crud App')

@section('page-script')
<script src="{{asset('js/laravel-validasi-management.js')}}?v={{ time() }}"></script>
<script>
  window.filterPembayaran = function(val) {
    var dt = window.dt_validasi || $('.datatables-validasi').DataTable();
    var idGelombang = $('#id_gelombang').val();
    var baseUrl = window.baseUrl || (document.documentElement.getAttribute('data-base-url') + '/');
    var targetUrl = baseUrl + 'psb_new/validasi_filter/' + idGelombang;
    
    if (val && val !== 'all') {
      targetUrl += (targetUrl.indexOf('?') >= 0 ? '&' : '?') + 'filter_pembayaran=' + encodeURIComponent(val);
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
      window.location = url.concat('/psb_new/validasi_filter/', $(this).val());
    });

    $(document).on('click', '.stat-filter-card', function () {
      var filter = $(this).data('filter');
      $('#filter_pembayaran').val(filter);
      window.filterPembayaran(filter);
    });

    $("#template_pesan_form").submit(function(e){
      e.preventDefault();
      const data = $(this).serialize();
      $.ajax({
        url: ''.concat(baseUrl).concat("psb_new").concat('/simpan_template_pesan'),
        data : data,
        method: "POST",
        success :function(data){
          alert("Data berhasil tersimpan");
          $(".modal").modal('hide');
        }
      });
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
    <div class="card h-100 stat-filter-card" data-filter="all" role="button" title="Klik untuk menampilkan semua calon santri">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-primary fw-bold">{{ number_format($totalPeserta) }}</h4>
            <span class="text-body fw-semibold">Total Calon Santri</span>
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
    <div class="card h-100 stat-filter-card" data-filter="sudah_lapor" role="button" title="Klik untuk memfilter yang sudah lapor pembayaran">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-info fw-bold">{{ number_format($sudahLapor) }}</h4>
            <span class="text-body fw-semibold">Sudah Lapor Bayar</span>
          </div>
          <span class="badge bg-label-info rounded p-2">
            <i class="mdi mdi-receipt-text-check-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-info mt-2 d-block">{{ $sudahValidasi }} divalidasi &bull; {{ $menungguValidasi }} diproses</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
    <div class="card h-100 stat-filter-card" data-filter="validasi" role="button" title="Klik untuk memfilter yang sudah divalidasi">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-success fw-bold">{{ number_format($sudahValidasi) }}</h4>
            <span class="text-body fw-semibold">Sudah Divalidasi</span>
          </div>
          <span class="badge bg-label-success rounded p-2">
            <i class="mdi mdi-check-decagram-outline mdi-24px"></i>
          </span>
        </div>
        <small class="text-success mt-2 d-block">Pembayaran valid & diterima</small>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3 mb-3 mb-xl-0">
    <div class="card h-100 stat-filter-card" data-filter="belum_bayar" role="button" title="Klik untuk memfilter yang belum bayar">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="content-left">
            <h4 class="mb-0 text-danger fw-bold">{{ number_format($belumBayar) }}</h4>
            <span class="text-body fw-semibold">Belum Bayar</span>
          </div>
          <span class="badge bg-label-danger rounded p-2">
            <i class="mdi mdi-cash-remove mdi-24px"></i>
          </span>
        </div>
        <small class="text-danger mt-2 d-block">Belum upload bukti pembayaran</small>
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
        <h5 class="card-title mb-0">PSB Validasi Pembayaran</h5>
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
            <label class="form-label mb-1 small fw-semibold">Filter Pembayaran:</label>
            <select name="filter_pembayaran" id="filter_pembayaran" class="form-select" onchange="filterPembayaran(this.value)">
              <option value="all">Semua Status Pembayaran</option>
              <option value="sudah_lapor">Sudah Melaporkan Pembayaran</option>
              <option value="validasi">Sudah Divalidasi (Valid)</option>
              <option value="diproses">Menunggu Validasi (Diproses)</option>
              <option value="belum_bayar">Belum Melakukan Pembayaran</option>
            </select>
          </div>
          <div class="col-md-3 col-sm-12 text-end pt-sm-0 pt-md-3">
            <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#templatePesan">
              <i class="mdi mdi-message-text-outline me-1"></i> Template Pesan
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="card-datatable table-responsive">
<textarea name='column' id='my_column' style="display:none">@foreach($indexed as $value) {{$value . "\n"}} @endforeach</textarea>
<input type="hidden" name="page" id='page' value='validasi'>
<input type="hidden" name="url" id='url' value='psb_new/validasi'>
<input type="hidden" name="title" id='title' value='Validasi'>
<input type="hidden" name="id_gelombang" id="id_gelombang" value="{{$id}}">
    <table class="datatables-{{strtolower($title)}} table">
      <thead class="table-light">
        <tr>
          <th></th>
          <th>Id</th>
          <th>Nama</th>
          <th>No. Pendaftaran</th>
          <th>Daftar Bayar</th>
          <th>Pembayaran</th>
          <th>Actions</th>
        </tr>
      </thead>
    </table>
  </div>
  <!-- Offcanvas to add new {{strtolower($title)}} -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAdd{{$title}}" aria-labelledby="offcanvasAdd{{$title}}Label">
    <div class="offcanvas-header">
      <h5 id="offcanvasAdd{{$title}}Label" class="offcanvas-title">Add {{$title}}</h5>
      <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mx-0 flex-grow-0">
      <form enctype="multipart/form-data" class="add-new-{{strtolower($title)}} pt-0" id="addNew{{$title}}Form">
        @csrf
        <input type="hidden" name="id" id="{{strtolower($title)}}_id">
        <div class="form-floating form-floating-outline mb-4">
          <input type="text" class="form-control" id="add-{{strtolower($title)}}-bank" placeholder="bank Pegirim | Ex : BRI" name="bank" />
          <label for="add-{{strtolower($title)}}-bank">Bank Pengirim</label>
        </div>
        <div class="form-floating form-floating-outline mb-4">
          <textarea  class="form-control" id="add-{{strtolower($title)}}-no_rekening" placeholder="No. Rekening" name="no_rekening" aria-label="John Doe"></textarea>
          <label for="add-{{strtolower($title)}}-no_rekening">No. Rekening</label>
        </div>
        <div class="form-floating form-floating-outline mb-4">
          <textarea  class="form-control" id="add-{{strtolower($title)}}-atas_nama" placeholder="Atas Nama" name="atas_nama" aria-label="Atas Nama"></textarea>
          <label for="add-{{strtolower($title)}}-atas_nama">Atas Nama</label>
        </div>

        <input type="hidden"  class="form-control" id="add-{{strtolower($title)}}-psb_peserta_id" placeholder="Atas Nama" name="psb_peserta_id" aria-label="Atas Nama">

        <div class="form-floating form-floating-outline mb-4" id="bukti_file">

        </div>
        <div class="form-floating form-floating-outline mb-4">
          <input type="file" class="form-control" id="add-{{strtolower($title)}}-file_bukti" placeholder="" name="bukti" />
          <label for="add-{{strtolower($title)}}-file_bukti">File Bukti</label>
        </div>
        <div class="form-floating form-floating-outline mb-4">
          <select name="status" id="add-{{strtolower($title)}}-status" class='form-control'>
            <option value="0">Belum Ada</option>
            <option value="1">Diproses</option>
            <option value="2">Diterima</option>
          </select>
          <label for="add-{{strtolower($title)}}-status">Status</label>
        </div>

        <button type="submit" class="btn btn-primary me-sm-3 me-1 data-submit">Submit</button>
        <button type="reset" class="btn btn-label-secondary" data-bs-dismiss="offcanvas">Cancel</button>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="templatePesan" tabindex="-1" aria-labelledby="templatePesanLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form enctype="multipart/form-data" class="template_pesan pt-0" id="template_pesan_form">
      <div class="modal-header">
        <h1 class="modal-title fs-5" id="exampleModalLabel">Template Pesan</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          @csrf
          <input type="hidden" name="id" value="{{$pesan->id}}">
          <div class="form-floating form-floating-outline mb-4">
            <textarea  class="form-control" id="template_pesan_text" placeholder="Template Pesan" name="template_pesan" aria-label="" style="height:200px">{{$pesan->pesan}}</textarea>
            <label for="template_pesan_text">Template Pesan</label>
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
    </div>
  </div>
</div>
@endsection
