/**
 * Page User List
 */

'use strict';

// Datatable (jquery)
$(function () {
  //initial variabl
  var page = $('#page').val();
  var title = $('#title').val();
  var url = $('#url').val();
  var my_column = $('#my_column').val();
  var pecah = my_column.split('\n');
  var my_data = [];
  console.log(my_data);
  pecah.forEach(function (item, index) {
    var temp = item.replace(/ /g, '');
    var data_obj = {
      data: temp
    };
    //alert(data_obj.data);
    my_data.push(data_obj);
  });
  //alert(data_obj);
  console.log(my_data);
  //alert(JSON.stringify(my_column.split('\n')));
  // Variable declaration for table
  var dt_table = $('.datatables-' + page),
    select2 = $('.select2'),
    view = baseUrl + 'app/' + page + '/view/',
    offCanvasForm = $('#offcanvasAdd' + title);
  if (select2.length) {
    var $this = select2;
    $this.wrap('<div class="position-relative"></div>').select2({
      placeholder: 'Select Country',
      dropdownParent: $this.parent()
    });
  }

  // ajax setup
  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
  });

  // datatable
  if (dt_table.length) {
    var dt = dt_table.DataTable({
      processing: true,
      serverSide: true,
      ajax: {
        url: baseUrl + url + '_filter/' + $("#id_gelombang").val(),
        data: function (d) {
          d.filter_pembayaran = $('#filter_pembayaran').val();
        }
      },
      columns: my_data,
      columnDefs: [
        {
          // For Responsive
          className: 'control',
          searchable: false,
          orderable: false,
          responsivePriority: 2,
          targets: 0,
          render: function render(data, type, full, meta) {
            return '';
          }
        },
        {
          searchable: false,
          orderable: false,
          targets: 1,
          render: function render(data, type, full, meta) {
            return '<span>'.concat(full.fake_id, '</span>');
          }
        },
        {
          // Actions
          targets: -1,
          title: 'Actions',
          searchable: false,
          orderable: false,
          render: function render(data, type, full, meta) {
            var hasil =
              '<div class="d-inline-flex align-items-center gap-1 text-nowrap">' +
              '<button class="btn btn-sm btn-icon edit-record" data-id="' +
              full['id'] +
              '" data-bs-toggle="offcanvas" data-bs-target="#offcanvasAdd' +
              title +
              '" data-bs-tooltip="tooltip" data-bs-placement="top" title="Verifikasi / Detail Pembayaran"><i class="mdi mdi-cash-check mdi-20px"></i></button>';

            var pengumuman = full['pengumuman_validasi_wa'];
            if (pengumuman == 0) {
              hasil +=
                '<a href="javascript:void(0)" data-id="' +
                full['id'] +
                '" class="btn_send_pengumuman btn btn-sm btn-icon" data-bs-tooltip="tooltip" data-bs-placement="top" title="Kirim WA Pengumuman Pendaftaran"><i class="mdi mdi-whatsapp mdi-20px text-success"></i></a>';
            } else {
              hasil +=
                '<span class="btn btn-sm btn-icon" data-bs-tooltip="tooltip" data-bs-placement="top" title="WA Pengumuman Pendaftaran Sudah Dikirim"><i class="mdi mdi-whatsapp mdi-20px text-secondary"></i></span>';
            }

            hasil += '</div>';
            return hasil;
          }
        },

        {
          targets: 5,
          className: 'text-center',
          render: function render(data, type, full, meta) {
            let $verified = parseInt(full['bayar'] || 0);
            const bukti = full['bukti'] || '';
            if ($verified === 0 && bukti !== '') {
              $verified = 1;
            }
            let hasil = '';
            if ($verified == 0) {
              const warned = full['pengumuman_warning'] && full['pengumuman_warning'] != 0;
              const warnedIcon = warned ? ' <i class="mdi mdi-check-all ms-1"></i>' : '';
              hasil =
                '<button type="button" class="btn btn-xs btn-label-danger btn-belum-bayar" ' +
                'data-id="' + full['id'] + '" ' +
                'data-nama="' + $('<div>').text(full['nama'] || '').html() + '" ' +
                'data-no="' + $('<div>').text(full['no_pendaftaran'] || '').html() + '" ' +
                'data-wa="' + $('<div>').text(full['no_wa'] || '-').html() + '" ' +
                'data-warning="' + (warned ? 1 : 0) + '" ' +
                'data-bs-tooltip="tooltip" data-bs-placement="top" title="Klik untuk ingatkan pembayaran via WA">' +
                '<i class="mdi mdi-close-circle-outline me-1"></i>Belum Bayar' + warnedIcon +
                '</button>';
            } else if ($verified == 1) {
              hasil = '<span class="badge bg-label-success"><i class="mdi mdi-check-circle-outline me-1"></i>Telah Diterima</span>';
            } else {
              hasil = '<span class="badge bg-success"><i class="mdi mdi-check-decagram-outline me-1"></i>Telah Diverifikasi</span>';
            }

            if (bukti !== '') {
              const ext = bukti.split('.').pop().toLowerCase();
              const fileUrl = 'https://psb.ppatq-rf.id/assets/images/upload/file_bukti/' + encodeURIComponent(bukti);
              if (ext === 'pdf') {
                hasil += '<br/><a href="' + fileUrl + '" target="_blank" class="badge bg-label-primary mt-1 d-inline-block" title="Lihat Bukti PDF"><i class="mdi mdi-file-pdf-box me-1"></i>Bukti PDF</a>';
              } else {
                hasil += '<br/><a href="' + fileUrl + '" target="_blank" class="badge bg-label-info mt-1 d-inline-block" title="Lihat Bukti ' + ext.toUpperCase() + '"><i class="mdi mdi-file-image-outline me-1"></i>Bukti ' + ext.toUpperCase() + '</a>';
              }
            }

            return hasil;
          }
        }
      ],
      order: [[2, 'desc']],
      dom:
        '<"row mx-2"' +
        '<"col-md-2"<"me-3"l>>' +
        '<"col-md-10"<"dt-action-buttons text-xl-end text-lg-start text-md-end text-start d-flex align-items-center justify-content-end flex-md-row flex-column mb-3 mb-md-0"fB>>' +
        '>t' +
        '<"row mx-2"' +
        '<"col-sm-12 col-md-6"i>' +
        '<"col-sm-12 col-md-6"p>' +
        '>',
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: 'Search..'
      },
      drawCallback: function () {
        $('.tooltip').remove();
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('.datatables-' + page + ' [data-bs-tooltip="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
          return new bootstrap.Tooltip(tooltipTriggerEl, {
            trigger: 'hover'
          });
        });
      },
      // Buttons with Dropdown
      buttons: [
        {
          extend: 'collection',
          className: 'btn btn-label-secondary dropdown-toggle mx-3',
          text: '<i class="mdi mdi-export-variant me-sm-1"></i>Export',
          buttons: [
            {
              extend: 'print',
              title: 'PSB Validasi Pembayaran',
              text: '<i class="mdi mdi-printer-outline me-1"></i>Print',
              className: 'dropdown-item',
              exportOptions: { columns: [1, 2, 3, 4] }
            },
            {
              extend: 'csv',
              title: 'PSB Validasi Pembayaran',
              text: '<i class="mdi mdi-file-document-outline me-1"></i>Csv',
              className: 'dropdown-item',
              exportOptions: { columns: [1, 2, 3, 4] }
            },
            {
              extend: 'excel',
              title: 'PSB Validasi Pembayaran',
              text: '<i class="mdi mdi-file-excel-outline me-1"></i>Excel',
              className: 'dropdown-item',
              exportOptions: { columns: [1, 2, 3, 4] }
            },
            {
              extend: 'pdf',
              title: 'PSB Validasi Pembayaran',
              text: '<i class="mdi mdi-file-pdf-box me-1"></i>Pdf',
              className: 'dropdown-item',
              exportOptions: { columns: [1, 2, 3, 4] }
            },
            {
              extend: 'copy',
              title: 'PSB Validasi Pembayaran',
              text: '<i class="mdi mdi-content-copy me-1"></i>Copy',
              className: 'dropdown-item',
              exportOptions: { columns: [1, 2, 3, 4] }
            }
          ]
        }
      ]
      // For responsive popup
    });

    window.dt_validasi = dt;

    window.filterPembayaran = function (val) {
      var table = window.dt_validasi || dt;
      var idGelombang = $("#id_gelombang").val();
      var targetUrl = baseUrl + url + '_filter/' + idGelombang;
      if (val && val !== 'all') {
        targetUrl += (targetUrl.indexOf('?') >= 0 ? '&' : '?') + 'filter_pembayaran=' + encodeURIComponent(val);
      }
      if (table && table.ajax) {
        table.ajax.url(targetUrl).load();
      }
      $('.stat-filter-card').removeClass('active-card');
      if (val) {
        $('[data-filter="' + val + '"]').addClass('active-card');
      }
    };

    $('#filter_pembayaran').on('change', function () {
      window.filterPembayaran($(this).val());
    });

    $(document).on('click', '.stat-filter-card', function () {
      var filter = $(this).data('filter');
      $('#filter_pembayaran').val(filter);
      window.filterPembayaran(filter);
    });
  }

  // Delete Record
  $(document).on('click', '.delete-record', function () {
    var id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // sweetalert for confirmation of delete
    Swal.fire({
      title: 'Are you sure?',
      text: "You won't be able to revert this!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete it!',
      customClass: {
        confirmButton: 'btn btn-primary me-3',
        cancelButton: 'btn btn-label-secondary'
      },
      buttonsStyling: false
    }).then(function (result) {
      if (result.value) {
        // delete the data
        $.ajax({
          type: 'DELETE',
          url: ''.concat(baseUrl).concat(page, '/').concat(id),
          success: function success() {
            dt.draw();
          },
          error: function error(_error) {
            console.log(_error);
          }
        });

        // success sweetalert
        Swal.fire({
          icon: 'success',
          title: 'Deleted!',
          text: 'The Record has been deleted!',
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      } else if (result.dismiss === Swal.DismissReason.cancel) {
        Swal.fire({
          title: 'Cancelled',
          text: 'The record is not deleted!',
          icon: 'error',
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      }
    });
  });

  // edit record
  $(document).on('click', '.edit-record', function () {
    var id = $(this).data('id'),
      dtrModal = $('.dtr-bs-modal.show');

    // hide responsive modal in small screen
    if (dtrModal.length) {
      dtrModal.modal('hide');
    }

    // changing the title of offcanvas
    $('#offcanvasAdd' + title + 'Label').html('Edit ' + title);

    // get data
    $.get(''.concat(baseUrl).concat(url, '/').concat(id, '/edit'), function (data) {
      $('#add-' + page + '-psb_peserta_id').val(id);
      Object.keys(data).forEach(function (key) {
        //console.log(key);
        if (key == 'id') $('#' + page + '_' + key).val(data[key]);
        else
          $('#add-' + page + '-' + key)
            .val(data[key])
            .trigger('change');

        if (key == 'bukti') {
          if (data[key]) {
            const $pecah = data[key].split('.');
            if ($pecah[1] == 'pdf') {
              $('#bukti_file')
                .html(`<object data="https://psb.ppatq-rf.id/assets/images/upload/file_bukti/${data[key]}" type="application/pdf" width="100%" height="400">
                          <p>PDF Link : <a href="https://psb.ppatq-rf.id/assets/images/upload/file_bukti/${data[key]}">to the PDF!</a></p>
                        </object>`);
            } else {
              $('#bukti_file').html(
                "<img src='https://psb.ppatq-rf.id/assets/images/upload/file_bukti/" + data[key] + "' width='100%'>"
              );
            }
          }
        }
      });
    });
  });
  $(document).on('click', '.btn_send_pengumuman', function () {
    const id = $(this).data('id');
    $.ajax({
      url: baseUrl + 'psb_new/kirim_file_pengumuman/' + id,
      method: 'GET',
      success: function success(status) {
        dt.draw();
        // sweetalert
        Swal.fire({
          icon: 'success',
          title: 'Successfully '.concat(status, '!'),
          text: ''.concat(title, ' ').concat(status, ' Successfully.'),
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      },
      error: function error(err) {
        offCanvasForm.offcanvas('hide');
        Swal.fire({
          title: 'Duplicate Entry!',
          text: title + ' Not Saved !',
          icon: 'error',
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      }
    });
  });
  $(document).on('click', '.btn-belum-bayar', function () {
    const id = $(this).data('id');
    const nama = $(this).data('nama');
    const no = $(this).data('no');
    const wa = $(this).data('wa');
    const warned = $(this).data('warning');

    $('#warning_peserta_id').val(id);
    $('#warning_nama_santri').text(nama);
    $('#warning_no_pendaftaran').text(no);
    $('#warning_no_wa').text(wa || '-');

    if (warned == 1) {
      $('#warning_status_badge').html('<span class="badge bg-label-success"><i class="mdi mdi-check-all me-1"></i>Sudah Pernah Diingatkan</span>');
    } else {
      $('#warning_status_badge').html('<span class="badge bg-label-warning"><i class="mdi mdi-clock-outline me-1"></i>Belum Pernah Diingatkan</span>');
    }

    $('#modalPeringatanBayar').modal('show');
  });

  $(document).on('click', '.btn_send_warning_modal', function () {
    const btn = $(this);
    const id = $('#warning_peserta_id').val();
    if (!id) return;

    const originalHtml = btn.html();
    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengirim...');

    $.ajax({
      url: baseUrl + 'psb_new/kirim_file_warning/' + id,
      method: 'GET',
      success: function success(status) {
        $('#modalPeringatanBayar').modal('hide');
        dt.draw();
        Swal.fire({
          icon: 'success',
          title: 'Berhasil Terkirim!',
          text: 'Pesan WA peringatan pembayaran berhasil dikirim ke wali santri.',
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      },
      error: function error(err) {
        Swal.fire({
          title: 'Gagal Mengirim!',
          text: 'Terjadi kesalahan saat mengirim pesan WA peringatan.',
          icon: 'error',
          customClass: {
            confirmButton: 'btn btn-danger'
          }
        });
      },
      complete: function () {
        btn.prop('disabled', false).html(originalHtml);
      }
    });
  });

  // changing the title
  $('.add-new').on('click', function () {
    $('#' + page + '_id').val(''); //reseting input field
    $('#offcanvasAdd' + title + 'Label').html('Add ' + title);
  });

  // validating form and updating data
  var addNewForm = document.getElementById('addNew' + title + 'Form');

  // user form validation
  var fv = FormValidation.formValidation(addNewForm, {
    fields: {
      name: {
        validators: {
          notEmpty: {
            message: 'Please enter Name'
          }
        }
      },
      description: {
        validators: {
          notEmpty: {
            message: 'Please enter your description'
          }
        }
      }
    },
    plugins: {
      trigger: new FormValidation.plugins.Trigger(),
      bootstrap5: new FormValidation.plugins.Bootstrap5({
        // Use this for enabling/changing valid/invalid class
        eleValidClass: '',
        rowSelector: function rowSelector(field, ele) {
          // field is the field name & ele is the field element
          return '.mb-4';
        }
      }),
      submitButton: new FormValidation.plugins.SubmitButton(),
      // Submit the form when all fields are valid
      // defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
      autoFocus: new FormValidation.plugins.AutoFocus()
    }
  }).on('core.form.valid', function () {
    // adding or updating user when form successfully validate
    //update file bukti jika ada ke api
    const formElement = $('#addNew' + title + 'Form');
    let data = new FormData(formElement[0]);
    const url_save = 'https://psb.ppatq-rf.id/api/simpan_bukti_bayar_api_admin';
    $.ajax({
      data: data,
      url: url_save,
      processData: false,
      contentType: false,
      method: 'POST',
      success: function success(status) {
        dt.draw();
        offCanvasForm.offcanvas('hide');

        // sweetalert
        Swal.fire({
          icon: 'success',
          title: 'Successfully '.concat(status, '!'),
          text: ''.concat(title, ' ').concat(status, ' Successfully.'),
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
      },
      error: function error(err) {
        offCanvasForm.offcanvas('hide');
        Swal.fire({
          icon: 'success',
          title: 'Successfully '.concat(status, '!'),
          text: ''.concat(title, ' ').concat(status, ' Successfully.'),
          customClass: {
            confirmButton: 'btn btn-success'
          }
        });
        // Swal.fire({
        //   title: 'Duplicate Entry!',
        //   text: title + ' Not Saved !',
        //   icon: 'error',
        //   customClass: {
        //     confirmButton: 'btn btn-success'
        //   }
        // });
      }
    });
  });

  // clearing form data when offcanvas hidden
  offCanvasForm.on('hidden.bs.offcanvas', function () {
    //fv.resetForm(true);
    $('#addNew' + title + 'Form').trigger('reset');
    $('#bukti_file').html('');
  });
});
