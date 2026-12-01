@php
  $currentSumber = $psb_peserta->sumber_informasi ?? '';
  $currentKet = $psb_peserta->sumber_informasi_keterangan ?? '';
@endphp

<div class="col-md-12 mt-4 pt-3 border-top">
  <div class="d-flex align-items-center gap-2 mb-3">
    <span class="badge bg-label-success rounded p-2">
      <i class="mdi mdi-bullhorn-outline mdi-20px"></i>
    </span>
    <div>
      <h6 class="mb-0 fw-bold">Mendapatkan Info PPATQ-RF Dari Mana?</h6>
      <small class="text-muted">Pilih salah satu sumber informasi utama yang mengenalkan Anda pada PPATQ-RF.</small>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-6">
      <label class="psb-option-card {{ $currentSumber === 'saudara_keluarga_alumni' ? 'is-selected' : '' }}">
        <input type="radio" name="sumber_informasi" value="saudara_keluarga_alumni" class="form-check-input" {{ $currentSumber === 'saudara_keluarga_alumni' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Saudara / Keluarga Besar / Alumni</div>
          <small class="text-muted d-block">Saudara, family, atau alumni PPATQ-RF</small>
        </div>
      </label>
    </div>
    <div class="col-md-6">
      <label class="psb-option-card {{ $currentSumber === 'sosial_media' ? 'is-selected' : '' }}">
        <input type="radio" name="sumber_informasi" value="sosial_media" class="form-check-input" {{ $currentSumber === 'sosial_media' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Sosial Media</div>
          <small class="text-muted d-block">Instagram, Facebook, YouTube, TikTok</small>
        </div>
      </label>
    </div>
    <div class="col-md-6">
      <label class="psb-option-card {{ $currentSumber === 'website_resmi' ? 'is-selected' : '' }}">
        <input type="radio" name="sumber_informasi" value="website_resmi" class="form-check-input" {{ $currentSumber === 'website_resmi' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Website Resmi</div>
          <small class="text-muted d-block">Website resmi ppatq-rf.id</small>
        </div>
      </label>
    </div>
    <div class="col-md-6">
      <label class="psb-option-card {{ $currentSumber === 'media_massa' ? 'is-selected' : '' }}">
        <input type="radio" name="sumber_informasi" value="media_massa" class="form-check-input" {{ $currentSumber === 'media_massa' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Media Massa</div>
          <small class="text-muted d-block">Koran, majalah, radio, atau berita online</small>
        </div>
      </label>
    </div>
    <div class="col-md-12">
      <label class="psb-option-card {{ $currentSumber === 'lainnya' ? 'is-selected' : '' }}">
        <input type="radio" name="sumber_informasi" id="sumber_lainnya_radio" value="lainnya" class="form-check-input" {{ $currentSumber === 'lainnya' ? 'checked' : '' }}>
        <div>
          <div class="fw-bold text-dark small">Lainnya...</div>
          <small class="text-muted d-block">Teman, brosur, acara, atau sumber informasi lain</small>
        </div>
      </label>
    </div>
  </div>

  <div id="wrapper_sumber_lainnya" class="mt-3 p-3 rounded bg-light border border-success {{ $currentSumber === 'lainnya' ? '' : 'd-none' }}">
    <label for="sumber_informasi_keterangan" class="form-label small fw-bold text-success">Sebutkan Sumber Informasi Lainnya:</label>
    <input type="text" name="sumber_informasi_keterangan" id="sumber_informasi_keterangan" class="form-control" placeholder="Contoh: Teman pengajian, brosur pondok, ustadz..." value="{{ $currentKet }}">
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  $('input[name="sumber_informasi"]').on('change', function() {
    $('input[name="sumber_informasi"]').closest('.psb-option-card').removeClass('is-selected');
    $(this).closest('.psb-option-card').addClass('is-selected');

    if ($(this).val() === 'lainnya') {
      $('#wrapper_sumber_lainnya').removeClass('d-none');
      $('#sumber_informasi_keterangan').focus();
    } else {
      $('#wrapper_sumber_lainnya').addClass('d-none');
      $('#sumber_informasi_keterangan').val('');
    }
  });
});
</script>
