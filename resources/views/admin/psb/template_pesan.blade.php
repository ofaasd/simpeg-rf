@extends('layouts/layoutMaster')

@section('title', $title . ' - PSB')

@section('content')
@include('admin/psb/menu_psb')

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h5 class="card-title mb-1">Template Pesan WA Calon Santri (/psb)</h5>
      <small class="text-muted">Template ini digunakan saat menekan tombol ikon WhatsApp pada halaman Daftar Calon Santri (`/psb`).</small>
    </div>
    <a href="{{ url('psb') }}" class="btn btn-outline-secondary btn-sm">
      <i class="mdi mdi-arrow-left me-1"></i> Kembali ke Daftar Calon Santri
    </a>
  </div>
  <div class="card-body">
    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="mdi mdi-check-circle-outline me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if(isset($errors) && $errors->any())
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    <div class="alert alert-info mb-4">
      <div class="fw-semibold mb-2"><i class="mdi mdi-information-outline me-1"></i> Variabel / Placeholder yang Tersedia (klik untuk menyisipkan):</div>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary insert-placeholder" data-token="@{{nama}}"><code>@{{nama}}</code> (Nama Calon Santri)</button>
        <button type="button" class="btn btn-sm btn-outline-primary insert-placeholder" data-token="@{{no_pendaftaran}}"><code>@{{no_pendaftaran}}</code> (No. Pendaftaran)</button>
        <button type="button" class="btn btn-sm btn-outline-primary insert-placeholder" data-token="@{{username}}"><code>@{{username}}</code> (Username)</button>
        <button type="button" class="btn btn-sm btn-outline-primary insert-placeholder" data-token="@{{password}}"><code>@{{password}}</code> (Password)</button>
      </div>
    </div>

    <form action="{{ url('psb_new/simpan_template_pesan') }}" method="POST" id="template_pesan_form">
      @csrf
      <input type="hidden" name="id" value="{{ $pesanPsb->id }}">
      <div class="mb-3">
        <label for="template_pesan_text" class="form-label fw-semibold">Isi Template Pesan WhatsApp</label>
        <textarea class="form-control" id="template_pesan_text" name="template_pesan" rows="16" required>{{ old('template_pesan', $pesanPsb->pesan) }}</textarea>
      </div>
      <div class="d-flex justify-content-end gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="mdi mdi-content-save-outline me-1"></i> Simpan Template Pesan
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  document.addEventListener("DOMContentLoaded", function () {
    const textarea = document.getElementById('template_pesan_text');
    document.querySelectorAll('.insert-placeholder').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const token = this.getAttribute('data-token');
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;
        textarea.value = text.substring(0, start) + token + text.substring(end);
        textarea.focus();
        textarea.selectionStart = textarea.selectionEnd = start + token.length;
      });
    });
  });
</script>
@endsection
