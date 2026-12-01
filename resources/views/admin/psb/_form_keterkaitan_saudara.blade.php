@php
  $keterkaitan = $psb_peserta->keterkaitan_saudara ?? 'tidak_ada';
  $saudaraId = $psb_peserta->saudara_id ?? '';
  $namaSaudara = $psb_peserta->nama_saudara ?? '';
  $kelasSaudara = $psb_peserta->kelas_saudara ?? '';
  $tahunLulusSaudara = $psb_peserta->tahun_lulus_saudara ?? '';
@endphp

<style>
  .psb-option-card {
    border: 2px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 0.85rem 1rem;
    cursor: pointer;
    transition: all 0.2s ease;
    background: #fff;
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
    height: 100%;
    margin-bottom: 0;
  }
  .psb-option-card:hover {
    border-color: #10b981;
    background-color: rgba(16, 185, 129, 0.04);
  }
  .psb-option-card.is-selected {
    border-color: #059669 !important;
    background-color: rgba(16, 185, 129, 0.08) !important;
    box-shadow: 0 2px 6px rgba(5, 150, 105, 0.12);
  }
  .psb-option-card .form-check-input {
    margin-top: 0.2rem;
    flex-shrink: 0;
  }
  .psb-option-card .form-check-input:checked {
    background-color: #059669;
    border-color: #059669;
  }
  .psb-autocomplete-dropdown {
    position: absolute;
    left: 0;
    right: 0;
    top: 100%;
    margin-top: 4px;
    background: #fff;
    border: 1px solid #d1fae5;
    border-radius: 0.75rem;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
    max-height: 260px;
    overflow-y: auto;
    z-index: 1050;
  }
  .psb-autocomplete-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.65rem 0.9rem;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    transition: background-color 0.15s ease;
  }
  .psb-autocomplete-item:last-child {
    border-bottom: none;
  }
  .psb-autocomplete-item:hover {
    background-color: #ecfdf5;
  }
</style>

<div class="col-md-12 mt-4 pt-3 border-top">
  <div class="d-flex align-items-center gap-2 mb-3">
    <span class="badge bg-label-success rounded p-2">
      <i class="mdi mdi-account-group-outline mdi-20px"></i>
    </span>
    <div>
      <h6 class="mb-0 fw-bold">Keterkaitan Saudara Kandung di PPATQ-RF</h6>
      <small class="text-muted">Pilih jika calon santri memiliki saudara kandung yang aktif atau alumni di pondok.</small>
    </div>
  </div>

  <!-- Radio Pilihan Keterkaitan -->
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <label class="psb-option-card {{ $keterkaitan === 'tidak_ada' ? 'is-selected' : '' }}">
        <input type="radio" name="keterkaitan_saudara" value="tidak_ada" class="form-check-input" {{ $keterkaitan === 'tidak_ada' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Tidak Ada Saudara Kandung</div>
          <small class="text-muted d-block">Tidak punya saudara di pondok</small>
        </div>
      </label>
    </div>
    <div class="col-md-4">
      <label class="psb-option-card {{ $keterkaitan === 'aktif' ? 'is-selected' : '' }}">
        <input type="radio" name="keterkaitan_saudara" value="aktif" class="form-check-input" {{ $keterkaitan === 'aktif' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Ada Saudara Aktif</div>
          <small class="text-muted d-block">Masih belajar di PPATQ-RF</small>
        </div>
      </label>
    </div>
    <div class="col-md-4">
      <label class="psb-option-card {{ $keterkaitan === 'alumni' ? 'is-selected' : '' }}">
        <input type="radio" name="keterkaitan_saudara" value="alumni" class="form-check-input" {{ $keterkaitan === 'alumni' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Ada Saudara Alumni</div>
          <small class="text-muted d-block">Sudah lulus dari PPATQ-RF</small>
        </div>
      </label>
    </div>
  </div>

  <!-- Hidden Inputs -->
  <input type="hidden" name="saudara_id" id="saudara_id" value="{{ $saudaraId }}">
  <input type="hidden" name="nama_saudara" id="nama_saudara" value="{{ $namaSaudara }}">
  <input type="hidden" name="kelas_saudara" id="kelas_saudara" value="{{ $kelasSaudara }}">
  <input type="hidden" name="tahun_lulus_saudara" id="tahun_lulus_saudara" value="{{ $tahunLulusSaudara }}">

  <!-- PANEL 1: SAUDARA AKTIF -->
  <div id="panel_saudara_aktif" class="p-3 rounded border border-success bg-light {{ $keterkaitan === 'aktif' ? '' : 'd-none' }}">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="small fw-bold text-success text-uppercase">
        <i class="mdi mdi-magnify me-1"></i> Cari Data Saudara Santri Aktif
      </span>
      <span class="badge bg-label-success">Ketik nama atau nomor induk</span>
    </div>

    <div class="position-relative mb-2">
      <div class="input-group">
        <span class="input-group-text"><i class="mdi mdi-account-search-outline"></i></span>
        <input type="text" id="search_santri_aktif_input" class="form-control" placeholder="Ketik nama santri aktif atau NIS..." autocomplete="off">
        <span id="spinner_aktif" class="input-group-text d-none">
          <span class="spinner-border spinner-border-sm text-success"></span>
        </span>
      </div>
      <div id="results_santri_aktif" class="psb-autocomplete-dropdown d-none"></div>
    </div>

    <div id="preview_santri_aktif" class="p-3 rounded bg-white border border-success d-flex align-items-center justify-content-between gap-2 {{ ($keterkaitan === 'aktif' && $namaSaudara) ? '' : 'd-none' }}">
      <div class="d-flex align-items-center gap-3">
        <img id="preview_aktif_foto" src="{{ asset('assets/img/avatars/1.png') }}" alt="Foto Santri" class="rounded-circle object-fit-cover border" style="width:48px;height:48px;" onerror="this.src='{{ asset('assets/img/avatars/1.png') }}'">
        <div>
          <small class="text-success fw-semibold text-uppercase d-block">Saudara Aktif Terpilih:</small>
          <div id="preview_aktif_nama" class="fw-bold text-dark">{{ $namaSaudara }}</div>
          <span id="preview_aktif_kelas" class="badge bg-label-success mt-1">Kelas: {{ $kelasSaudara ?: '-' }}</span>
        </div>
      </div>
      <button type="button" id="btn_clear_aktif" class="btn btn-sm btn-outline-danger">
        <i class="mdi mdi-close me-1"></i> Batal
      </button>
    </div>
  </div>

  <!-- PANEL 2: SAUDARA ALUMNI -->
  <div id="panel_saudara_alumni" class="p-3 rounded border border-warning bg-light {{ $keterkaitan === 'alumni' ? '' : 'd-none' }}">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="small fw-bold text-warning text-uppercase">
        <i class="mdi mdi-school-outline me-1"></i> Cari Data Saudara Alumni
      </span>
      <span class="badge bg-label-warning">Ketik nama atau nomor induk</span>
    </div>

    <div class="position-relative mb-2">
      <div class="input-group">
        <span class="input-group-text"><i class="mdi mdi-account-school-outline"></i></span>
        <input type="text" id="search_santri_alumni_input" class="form-control" placeholder="Ketik nama alumni atau NIS..." autocomplete="off">
        <span id="spinner_alumni" class="input-group-text d-none">
          <span class="spinner-border spinner-border-sm text-warning"></span>
        </span>
      </div>
      <div id="results_santri_alumni" class="psb-autocomplete-dropdown d-none"></div>
    </div>

    <div id="preview_santri_alumni" class="p-3 rounded bg-white border border-warning d-flex align-items-center justify-content-between gap-2 mb-3 {{ ($keterkaitan === 'alumni' && $saudaraId && $namaSaudara) ? '' : 'd-none' }}">
      <div class="d-flex align-items-center gap-3">
        <img id="preview_alumni_foto" src="{{ asset('assets/img/avatars/1.png') }}" alt="Foto Alumni" class="rounded-circle object-fit-cover border" style="width:48px;height:48px;" onerror="this.src='{{ asset('assets/img/avatars/1.png') }}'">
        <div>
          <small class="text-warning fw-semibold text-uppercase d-block">Saudara Alumni Terpilih:</small>
          <div id="preview_alumni_nama" class="fw-bold text-dark">{{ $namaSaudara }}</div>
          <span id="preview_alumni_tahun" class="badge bg-label-warning mt-1">Tahun Lulus: {{ $tahunLulusSaudara ?: '-' }}</span>
        </div>
      </div>
      <button type="button" id="btn_clear_alumni" class="btn btn-sm btn-outline-danger">
        <i class="mdi mdi-close me-1"></i> Batal
      </button>
    </div>

    <div class="pt-2 border-top">
      <small class="fw-bold text-muted d-block mb-2">
        <i class="mdi mdi-pencil-outline text-warning me-1"></i> Jika nama alumni tidak ditemukan di daftar atas, ketik manual di sini:
      </small>
      <div class="row g-2">
        <div class="col-md-8">
          <label for="manual_nama_alumni" class="form-label small mb-1">Nama Lengkap Alumni</label>
          <input type="text" id="manual_nama_alumni" class="form-control" placeholder="Contoh: Muhammad Ihsan" value="{{ ($keterkaitan === 'alumni' && !$saudaraId) ? $namaSaudara : '' }}">
        </div>
        <div class="col-md-4">
          <label for="manual_tahun_lulus_alumni" class="form-label small mb-1">Tahun Lulus</label>
          <input type="number" id="manual_tahun_lulus_alumni" class="form-control" placeholder="Contoh: 2022" min="2000" max="2099" value="{{ ($keterkaitan === 'alumni' && !$saudaraId) ? $tahunLulusSaudara : '' }}">
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const searchAktifUrl = "{{ url('psb/search_santri_aktif') }}";
  const searchAlumniUrl = "{{ url('psb/search_santri_alumni') }}";
  const defaultAvatar = "{{ asset('assets/img/avatars/1.png') }}";
  let debounceAktifTimer = null;
  let debounceAlumniTimer = null;

  $('input[name="keterkaitan_saudara"]').on('change', function() {
    const val = $(this).val();
    $('input[name="keterkaitan_saudara"]').closest('.psb-option-card').removeClass('is-selected');
    $(this).closest('.psb-option-card').addClass('is-selected');

    if (val === 'tidak_ada') {
      $('#panel_saudara_aktif').addClass('d-none');
      $('#panel_saudara_alumni').addClass('d-none');
      $('#saudara_id, #nama_saudara, #kelas_saudara, #tahun_lulus_saudara').val('');
      $('#preview_santri_aktif, #preview_santri_alumni').addClass('d-none');
      $('#manual_nama_alumni, #manual_tahun_lulus_alumni').val('');
    } else if (val === 'aktif') {
      $('#panel_saudara_aktif').removeClass('d-none');
      $('#panel_saudara_alumni').addClass('d-none');
      $('#tahun_lulus_saudara, #manual_nama_alumni, #manual_tahun_lulus_alumni').val('');
      setTimeout(() => $('#search_santri_aktif_input').focus(), 100);
    } else if (val === 'alumni') {
      $('#panel_saudara_aktif').addClass('d-none');
      $('#panel_saudara_alumni').removeClass('d-none');
      $('#kelas_saudara').val('');
      setTimeout(() => $('#search_santri_alumni_input').focus(), 100);
    }
  });

  $('#search_santri_aktif_input').on('input', function() {
    const query = $(this).val().trim();
    clearTimeout(debounceAktifTimer);
    if (query.length < 2) {
      $('#results_santri_aktif').html('').addClass('d-none');
      $('#spinner_aktif').addClass('d-none');
      return;
    }

    $('#spinner_aktif').removeClass('d-none');
    debounceAktifTimer = setTimeout(function() {
      $.get(searchAktifUrl, { q: query }, function(list) {
        $('#spinner_aktif').addClass('d-none');
        if (!Array.isArray(list)) list = JSON.parse(list);
        if (list.length === 0) {
          $('#results_santri_aktif').html(
            '<div class="p-3 text-center small text-muted">Tidak ditemukan santri aktif dengan kata kunci "<strong>' + $('<div>').text(query).html() + '</strong>"</div>'
          ).removeClass('d-none');
        } else {
          let html = '';
          list.forEach(function(item) {
            const photo = item.photo || defaultAvatar;
            html +=
              '<div class="psb-autocomplete-item item-santri-aktif" data-id="' + item.id + '" data-nama="' + $('<div>').text(item.nama).html() + '" data-kelas="' + (item.kelas || '-') + '" data-photo="' + photo + '">' +
                '<img src="' + photo + '" class="rounded-circle object-fit-cover border" style="width:38px;height:38px;" onerror="this.src=\'' + defaultAvatar + '\'">' +
                '<div class="flex-grow-1">' +
                  '<div class="fw-bold small text-dark">' + $('<div>').text(item.nama).html() + '</div>' +
                  '<small class="text-muted"><span class="badge bg-label-success me-1">Kelas: ' + (item.kelas || '-') + '</span> NIS: ' + (item.no_induk || '-') + '</small>' +
                '</div>' +
                '<span class="badge bg-label-success">Pilih</span>' +
              '</div>';
          });
          $('#results_santri_aktif').html(html).removeClass('d-none');
        }
      }).fail(function() {
        $('#spinner_aktif').addClass('d-none');
      });
    }, 300);
  });

  $(document).on('click', '.item-santri-aktif', function() {
    const id = $(this).data('id');
    const nama = $(this).data('nama');
    const kelas = $(this).data('kelas');
    const photo = $(this).data('photo');

    $('#saudara_id').val(id);
    $('#nama_saudara').val(nama);
    $('#kelas_saudara').val(kelas);
    $('#tahun_lulus_saudara').val('');

    $('#preview_aktif_foto').attr('src', photo);
    $('#preview_aktif_nama').text(nama);
    $('#preview_aktif_kelas').text('Kelas: ' + (kelas || '-'));
    $('#preview_santri_aktif').removeClass('d-none');
    $('#results_santri_aktif').addClass('d-none');
    $('#search_santri_aktif_input').val('');
  });

  $('#btn_clear_aktif').on('click', function() {
    $('#saudara_id, #nama_saudara, #kelas_saudara').val('');
    $('#preview_santri_aktif').addClass('d-none');
    $('#search_santri_aktif_input').val('').focus();
  });

  $('#search_santri_alumni_input').on('input', function() {
    const query = $(this).val().trim();
    clearTimeout(debounceAlumniTimer);
    if (query.length < 2) {
      $('#results_santri_alumni').html('').addClass('d-none');
      $('#spinner_alumni').addClass('d-none');
      return;
    }

    $('#spinner_alumni').removeClass('d-none');
    debounceAlumniTimer = setTimeout(function() {
      $.get(searchAlumniUrl, { q: query }, function(list) {
        $('#spinner_alumni').addClass('d-none');
        if (!Array.isArray(list)) list = JSON.parse(list);
        if (list.length === 0) {
          $('#results_santri_alumni').html(
            '<div class="p-3 text-center small text-muted">Tidak ditemukan alumni dengan kata kunci "<strong>' + $('<div>').text(query).html() + '</strong>". Silakan ketik manual di bawah.</div>'
          ).removeClass('d-none');
        } else {
          let html = '';
          list.forEach(function(item) {
            const photo = item.photo || defaultAvatar;
            html +=
              '<div class="psb-autocomplete-item item-santri-alumni" data-id="' + item.id + '" data-nama="' + $('<div>').text(item.nama).html() + '" data-tahun="' + (item.tahun_lulus || '') + '" data-photo="' + photo + '">' +
                '<img src="' + photo + '" class="rounded-circle object-fit-cover border" style="width:38px;height:38px;" onerror="this.src=\'' + defaultAvatar + '\'">' +
                '<div class="flex-grow-1">' +
                  '<div class="fw-bold small text-dark">' + $('<div>').text(item.nama).html() + '</div>' +
                  '<small class="text-muted"><span class="badge bg-label-warning me-1">Lulus: ' + (item.tahun_lulus || '-') + '</span> NIS: ' + (item.no_induk || '-') + '</small>' +
                '</div>' +
                '<span class="badge bg-label-warning">Pilih</span>' +
              '</div>';
          });
          $('#results_santri_alumni').html(html).removeClass('d-none');
        }
      }).fail(function() {
        $('#spinner_alumni').addClass('d-none');
      });
    }, 300);
  });

  $(document).on('click', '.item-santri-alumni', function() {
    const id = $(this).data('id');
    const nama = $(this).data('nama');
    const tahun = $(this).data('tahun');
    const photo = $(this).data('photo');

    $('#saudara_id').val(id);
    $('#nama_saudara').val(nama);
    $('#tahun_lulus_saudara').val(tahun);
    $('#kelas_saudara').val('');
    $('#manual_nama_alumni, #manual_tahun_lulus_alumni').val('');

    $('#preview_alumni_foto').attr('src', photo);
    $('#preview_alumni_nama').text(nama);
    $('#preview_alumni_tahun').text('Tahun Lulus: ' + (tahun || '-'));
    $('#preview_santri_alumni').removeClass('d-none');
    $('#results_santri_alumni').addClass('d-none');
    $('#search_santri_alumni_input').val('');
  });

  $('#btn_clear_alumni').on('click', function() {
    $('#saudara_id, #nama_saudara, #tahun_lulus_saudara, #manual_nama_alumni, #manual_tahun_lulus_alumni').val('');
    $('#preview_santri_alumni').addClass('d-none');
    $('#search_santri_alumni_input').val('').focus();
  });

  $('#manual_nama_alumni, #manual_tahun_lulus_alumni').on('input', function() {
    const manualNama = $('#manual_nama_alumni').val().trim();
    const manualTahun = $('#manual_tahun_lulus_alumni').val().trim();
    if (manualNama.length > 0 || manualTahun.length > 0) {
      $('#saudara_id').val('');
      $('#nama_saudara').val(manualNama);
      $('#tahun_lulus_saudara').val(manualTahun);
      $('#preview_santri_alumni').addClass('d-none');
    }
  });

  $(document).on('click', function(e) {
    if (!$(e.target).closest('#search_santri_aktif_input, #results_santri_aktif').length) {
      $('#results_santri_aktif').addClass('d-none');
    }
    if (!$(e.target).closest('#search_santri_alumni_input, #results_santri_alumni').length) {
      $('#results_santri_alumni').addClass('d-none');
    }
  });
});
</script>
