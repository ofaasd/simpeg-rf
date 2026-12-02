<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PsbPesertaOnline;
use App\Models\PsbSekolahAsal;
use App\Models\PsbWaliPesertum;
use App\Models\PsbBerkasPendukung;
use App\Models\PsbBuktiPembayaran;
use App\Models\PsbSeragam;
use App\Models\UserPsb;
use App\Models\PsbGelombang;
use App\Models\Province;
use App\Models\City;
use App\Models\ProvinsiTbl;
use App\Models\KotaKabTbl;
use App\Models\KecamatanTbl;
use App\Models\KelurahanTbl;
use App\Models\TemplatePesan;
use App\Models\TahunAjaran;
use App\Helpers\Helpers_wa;
use App\Exports\PsbExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use PDF;

use DateTime;

class psb extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public $array_bulan = [
    1 => 'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
  ];
  public $indexed = ['', 'id', 'no_pendaftaran', 'nama', 'ttl', 'status', 'status_ujian', 'status_diterima'];
  public $indexed2 = ['', 'id', 'nama', 'no_pendaftaran', 'ttl', 'bayar'];
  public function index(Request $request, int $id=0)
  {
    //
    if($id == 0){
      $id_gelombang = PsbGelombang::orderBy('id','desc')->first()->id;
    }else{
      $id_gelombang = $id;
    }
    if (empty($request->input('length'))) {
      $title = 'Psb';
      $indexed = $this->indexed;
      $gelombang = PsbGelombang::orderBy('id','desc')->get();

      // Statistik Berkas PSB untuk Gelombang Terpilih
      $totalPendaftar = DB::table('psb_peserta_online')
          ->where('gelombang_id', $id_gelombang)
          ->whereNull('deleted_at')
          ->count();

      $berkasLengkap = DB::table('psb_peserta_online')
          ->join('psb_berkas_pendukung', function($join) {
              $join->on('psb_peserta_online.id', '=', 'psb_berkas_pendukung.psb_peserta_id')
                   ->whereNull('psb_berkas_pendukung.deleted_at');
          })
          ->where('psb_peserta_online.gelombang_id', $id_gelombang)
          ->whereNull('psb_peserta_online.deleted_at')
          ->whereNotNull('psb_berkas_pendukung.file_kk')->where('psb_berkas_pendukung.file_kk', '!=', '')
          ->whereNotNull('psb_berkas_pendukung.file_ktp')->where('psb_berkas_pendukung.file_ktp', '!=', '')
          ->whereNotNull('psb_berkas_pendukung.file_rapor')->where('psb_berkas_pendukung.file_rapor', '!=', '')
          ->whereNotNull('psb_berkas_pendukung.file_photo')->where('psb_berkas_pendukung.file_photo', '!=', '')
          ->count();

      $sudahMengumpulkan = DB::table('psb_peserta_online')
          ->join('psb_berkas_pendukung', function($join) {
              $join->on('psb_peserta_online.id', '=', 'psb_berkas_pendukung.psb_peserta_id')
                   ->whereNull('psb_berkas_pendukung.deleted_at');
          })
          ->where('psb_peserta_online.gelombang_id', $id_gelombang)
          ->whereNull('psb_peserta_online.deleted_at')
          ->where(function($q) {
              $q->where(function($sq) { $sq->whereNotNull('file_kk')->where('file_kk', '!=', ''); })
                ->orWhere(function($sq) { $sq->whereNotNull('file_ktp')->where('file_ktp', '!=', ''); })
                ->orWhere(function($sq) { $sq->whereNotNull('file_rapor')->where('file_rapor', '!=', ''); })
                ->orWhere(function($sq) { $sq->whereNotNull('file_photo')->where('file_photo', '!=', ''); });
          })
          ->count();

      $belumMengumpulkan = $totalPendaftar - $sudahMengumpulkan;
      $berkasBelumLengkap = $totalPendaftar - $berkasLengkap;
      $berkasSebagian = $sudahMengumpulkan - $berkasLengkap;

      return view('admin.psb.index', compact(
          'title',
          'indexed',
          'gelombang',
          'id',
          'totalPendaftar',
          'berkasLengkap',
          'berkasBelumLengkap',
          'berkasSebagian',
          'belumMengumpulkan',
          'sudahMengumpulkan'
      ));
    } else {
      $columns = [
        1 => 'id',
        2 => 'no_pendaftaran',
        3 => 'nama',
        4 => 'ttl',
        5 => 'status',
        6 => 'status_ujian',
        7 => 'status_diterima',
      ];

      $filter_berkas = $request->input('filter_berkas');

      $query = PsbPesertaOnline::where('gelombang_id', $id_gelombang);

      // Filter Berkas
      if (!empty($filter_berkas) && $filter_berkas !== 'all') {
        if ($filter_berkas === 'sudah') {
          // Sudah mengumpulkan berkas (baik salah satu maupun semuanya)
          $query->whereExists(function($sub) {
            $sub->select('id')
                ->from('psb_berkas_pendukung')
                ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
                ->whereNull('psb_berkas_pendukung.deleted_at')
                ->where(function($f) {
                    $f->where(function($x) { $x->whereNotNull('file_kk')->where('file_kk', '!=', ''); })
                      ->orWhere(function($x) { $x->whereNotNull('file_ktp')->where('file_ktp', '!=', ''); })
                      ->orWhere(function($x) { $x->whereNotNull('file_rapor')->where('file_rapor', '!=', ''); })
                      ->orWhere(function($x) { $x->whereNotNull('file_photo')->where('file_photo', '!=', ''); });
                });
          });
        } elseif ($filter_berkas === 'lengkap') {
          // Berkas lengkap semuanya (KK, KTP, Rapor, Foto)
          $query->whereExists(function($sub) {
            $sub->select('id')
                ->from('psb_berkas_pendukung')
                ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
                ->whereNull('psb_berkas_pendukung.deleted_at')
                ->whereNotNull('file_kk')->where('file_kk', '!=', '')
                ->whereNotNull('file_ktp')->where('file_ktp', '!=', '')
                ->whereNotNull('file_rapor')->where('file_rapor', '!=', '')
                ->whereNotNull('file_photo')->where('file_photo', '!=', '');
          });
        } elseif ($filter_berkas === 'belum_lengkap') {
          // Belum lengkap (sebagian atau belum ada sama sekali)
          $query->where(function($q) {
            $q->whereNotExists(function($sub) {
              $sub->select('id')
                  ->from('psb_berkas_pendukung')
                  ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
                  ->whereNull('psb_berkas_pendukung.deleted_at')
                  ->whereNotNull('file_kk')->where('file_kk', '!=', '')
                  ->whereNotNull('file_ktp')->where('file_ktp', '!=', '')
                  ->whereNotNull('file_rapor')->where('file_rapor', '!=', '')
                  ->whereNotNull('file_photo')->where('file_photo', '!=', '');
            });
          });
        } elseif ($filter_berkas === 'sebagian') {
          // Sebagian (sudah kumpul salah satu, tapi belum lengkap)
          $query->whereExists(function($sub) {
            $sub->select('id')
                ->from('psb_berkas_pendukung')
                ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
                ->whereNull('psb_berkas_pendukung.deleted_at')
                ->where(function($any) {
                    $any->where(function($f) { $f->whereNotNull('file_kk')->where('file_kk', '!=', ''); })
                        ->orWhere(function($f) { $f->whereNotNull('file_ktp')->where('file_ktp', '!=', ''); })
                        ->orWhere(function($f) { $f->whereNotNull('file_rapor')->where('file_rapor', '!=', ''); })
                        ->orWhere(function($f) { $f->whereNotNull('file_photo')->where('file_photo', '!=', ''); });
                })
                ->where(function($missing) {
                    $missing->whereNull('file_kk')->orWhere('file_kk', '')
                            ->orWhereNull('file_ktp')->orWhere('file_ktp', '')
                            ->orWhereNull('file_rapor')->orWhere('file_rapor', '')
                            ->orWhereNull('file_photo')->orWhere('file_photo', '');
                });
          });
        } elseif ($filter_berkas === 'belum') {
          // Sama sekali belum mengumpulkan berkas
          $query->where(function($q) {
            $q->whereNotExists(function($sub) {
              $sub->select('id')
                  ->from('psb_berkas_pendukung')
                  ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
                  ->whereNull('psb_berkas_pendukung.deleted_at');
            })->orWhereExists(function($sub) {
              $sub->select('id')
                  ->from('psb_berkas_pendukung')
                  ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
                  ->whereNull('psb_berkas_pendukung.deleted_at')
                  ->where(function($f) { $f->whereNull('file_kk')->orWhere('file_kk', ''); })
                  ->where(function($f) { $f->whereNull('file_ktp')->orWhere('file_ktp', ''); })
                  ->where(function($f) { $f->whereNull('file_rapor')->orWhere('file_rapor', ''); })
                  ->where(function($f) { $f->whereNull('file_photo')->orWhere('file_photo', ''); });
            });
          });
        }
      }

      $totalData = (clone $query)->count();

      $limit = $request->input('length');
      $start = $request->input('start');
      $order = $columns[$request->input('order.0.column')] ?? 'created_at';
      $dir = $request->input('order.0.dir') ?? 'desc';

      if (empty($request->input('search.value'))) {
        $PsbPesertaOnline = $query->offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
        $totalFiltered = $totalData;
      } else {
        $search = $request->input('search.value');

        $query->where(function ($q) use ($search) {
          $q->where('id', 'LIKE', "%{$search}%")
            ->orWhere('nama', 'LIKE', "%{$search}%")
            ->orWhere('no_pendaftaran', 'LIKE', "%{$search}%");
        });

        $totalFiltered = (clone $query)->count();

        $PsbPesertaOnline = $query->offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
      }

      $data = [];

      if (!empty($PsbPesertaOnline)) {
        // providing a dummy id instead of database ids
        $ids = $start;

        foreach ($PsbPesertaOnline as $row) {
          $tanggal_lahir = date('Y-m-d', $row->tanggal_lahir);
          $dob = new DateTime($tanggal_lahir);
          $today = new DateTime('today');
          $year = $dob->diff($today)->y;
          $month = $dob->diff($today)->m;
          $day = $dob->diff($today)->d;
          $psbBerkas = PsbBerkasPendukung::where('psb_peserta_id', $row->id)->first();
          $user = UserPsb::where('no_pendaftaran', $row->no_pendaftaran)->first();
          $walisan = PsbWaliPesertum::where('psb_peserta_id', $row->id)->first();
          $PsbSeragam = PsbSeragam::where('psb_peserta_id', $row->id)->first();
          $nestedData['id'] = $row->id;
          $nestedData['fake_id'] = ++$ids;
          $nestedData['no_pendaftaran'] = $row->no_pendaftaran . '';
          $nestedData['nama'] = substr($row->nama, 0, 15) ?? '';
          $nestedData['nama_lengkap'] = $row->nama;
          $nestedData['tempat_lahir'] = $row->tempat_lahir ?? '';
          $nestedData['tanggal_lahir'] = !empty($row->tanggal_lahir) ? date('d-m-Y', $row->tanggal_lahir) : '';
          $nestedData['status'] = $row->status ?? '';
          $nestedData['status_ujian'] = $row->status_ujian ?? '';
          $nestedData['status_diterima'] = $row->status_diterima ?? '';
          $nestedData['tanggal_daftar'] = date('d-m-Y H:i:s', strtotime($row->created_at));
          $nestedData['file_photo'] = $psbBerkas->file_photo ?? '';
          $nestedData['file_kk'] = $psbBerkas->file_kk ?? '';
          $nestedData['file_ktp'] = $psbBerkas->file_ktp ?? '';
          $nestedData['file_rapor'] = $psbBerkas->file_rapor ?? '';

          $countUploaded = (!empty($psbBerkas->file_kk) ? 1 : 0) +
                           (!empty($psbBerkas->file_ktp) ? 1 : 0) +
                           (!empty($psbBerkas->file_rapor) ? 1 : 0) +
                           (!empty($psbBerkas->file_photo) ? 1 : 0);
          if ($countUploaded == 4) {
            $statusBerkas = 'lengkap';
          } elseif ($countUploaded > 0) {
            $statusBerkas = 'sebagian';
          } else {
            $statusBerkas = 'belum';
          }
          $nestedData['status_berkas'] = $statusBerkas;
          $nestedData['berkas_count'] = $countUploaded;

          $nestedData['no_wa'] = $walisan->no_hp ?? '';
          $nestedData['password'] = $user->password_ori ?? '';
          $nestedData['umur_tahun'] = $year ?? '';
          $nestedData['umur_bulan'] = $month ?? '';
          $nestedData['jenis_kelamin'] = $row->jenis_kelamin ?? '';
          $nestedData['berat_badan'] = $PsbSeragam->berat_badan ?? '';
          $nestedData['tinggi_badan'] = $PsbSeragam->tinggi_badan ?? '';
          $nestedData['lingkar_dada'] = $PsbSeragam->lingkar_dada ?? '';
          $nestedData['lingkar_pinggul'] = $PsbSeragam->lingkar_pinggul ?? '';
          $nestedData['username'] = $user->username ?? '';
          $data[] = $nestedData;
        }
      }

      return response()->json([
        'draw' => intval($request->input('draw')),
        'recordsTotal' => intval($totalData),
        'recordsFiltered' => intval($totalFiltered),
        'code' => 200,
        'data' => $data,
      ]);
    }
  }
  public function validasi(Request $request, int $id = 0)
  {
    if($id == 0){
      $id_gelombang = PsbGelombang::orderBy('id','desc')->first()->id;
    }else{
      $id_gelombang = $id;
    }
    if (empty($request->input('length'))) {
      $title = 'Validasi';
      $indexed = $this->indexed2;
      $pesan = TemplatePesan::where('status', 1)->first();
      $gelombang = PsbGelombang::orderBy('id','desc')->get();

      // Statistics for Validasi Pembayaran
      $totalPeserta = PsbPesertaOnline::where('gelombang_id', $id_gelombang)->count();

      // Sudah Melaporkan Pembayaran: ada bukti pembayaran status 1/2 ATAU sudah upload file bukti
      $sudahLapor = PsbPesertaOnline::where('gelombang_id', $id_gelombang)
        ->whereExists(function($q) {
          $q->select('id')
            ->from('psb_bukti_pembayaran')
            ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
            ->where(function($sub) {
              $sub->whereIn('status', [1, 2])
                  ->orWhere(function($f) {
                    $f->whereNotNull('bukti')->where('bukti', '!=', '');
                  });
            });
        })->count();

      // Sudah Validasi: ada bukti pembayaran status 2
      $sudahValidasi = PsbPesertaOnline::where('gelombang_id', $id_gelombang)
        ->whereExists(function($q) {
          $q->select('id')
            ->from('psb_bukti_pembayaran')
            ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
            ->where('status', 2);
        })->count();

      // Telah Diterima (Belum Diverifikasi): ada status 1 atau file bukti, dan belum ada status 2
      $menungguValidasi = PsbPesertaOnline::where('gelombang_id', $id_gelombang)
        ->whereExists(function($q) {
          $q->select('id')
            ->from('psb_bukti_pembayaran')
            ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
            ->where(function($sub) {
              $sub->where('status', 1)
                  ->orWhere(function($f) {
                    $f->whereNotNull('bukti')->where('bukti', '!=', '');
                  });
            });
        })
        ->whereNotExists(function($q) {
          $q->select('id')
            ->from('psb_bukti_pembayaran')
            ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
            ->where('status', 2);
        })->count();

      // Belum Melakukan Pembayaran: tidak ada status 1/2 dan tidak ada file bukti
      $belumBayar = PsbPesertaOnline::where('gelombang_id', $id_gelombang)
        ->whereNotExists(function($q) {
          $q->select('id')
            ->from('psb_bukti_pembayaran')
            ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
            ->where(function($sub) {
              $sub->whereIn('status', [1, 2])
                  ->orWhere(function($f) {
                    $f->whereNotNull('bukti')->where('bukti', '!=', '');
                  });
            });
        })->count();

      return view('admin.psb.validasi', compact(
        'title',
        'pesan',
        'indexed',
        'gelombang',
        'id',
        'totalPeserta',
        'sudahLapor',
        'sudahValidasi',
        'menungguValidasi',
        'belumBayar'
      ));
    } else {
      $columns = [
        1 => 'id',
        2 => 'nama',
        3 => 'no_pendaftaran',
        4 => 'ttl',
        5 => 'bayar',
      ];

      $filter_pembayaran = $request->input('filter_pembayaran');

      $query = PsbPesertaOnline::where('gelombang_id', $id_gelombang);

      // Filter Status Pembayaran
      if (!empty($filter_pembayaran) && $filter_pembayaran !== 'all') {
        if ($filter_pembayaran === 'sudah_lapor') {
          $query->whereExists(function($q) {
            $q->select('id')
              ->from('psb_bukti_pembayaran')
              ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
              ->where(function($sub) {
                $sub->whereIn('status', [1, 2])
                    ->orWhere(function($f) {
                      $f->whereNotNull('bukti')->where('bukti', '!=', '');
                    });
              });
          });
        } elseif ($filter_pembayaran === 'validasi' || $filter_pembayaran === '2') {
          $query->whereExists(function($q) {
            $q->select('id')
              ->from('psb_bukti_pembayaran')
              ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
              ->where('status', 2);
          });
        } elseif ($filter_pembayaran === 'diproses' || $filter_pembayaran === '1') {
          $query->whereExists(function($q) {
            $q->select('id')
              ->from('psb_bukti_pembayaran')
              ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
              ->where(function($sub) {
                $sub->where('status', 1)
                    ->orWhere(function($f) {
                      $f->whereNotNull('bukti')->where('bukti', '!=', '');
                    });
              });
          })->whereNotExists(function($q) {
            $q->select('id')
              ->from('psb_bukti_pembayaran')
              ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
              ->where('status', 2);
          });
        } elseif ($filter_pembayaran === 'belum_bayar' || $filter_pembayaran === '0') {
          $query->whereNotExists(function($q) {
            $q->select('id')
              ->from('psb_bukti_pembayaran')
              ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
              ->where(function($sub) {
                $sub->whereIn('status', [1, 2])
                    ->orWhere(function($f) {
                      $f->whereNotNull('bukti')->where('bukti', '!=', '');
                    });
              });
          });
        }
      }

      $totalData = (clone $query)->count();

      $limit = $request->input('length');
      $start = $request->input('start');
      $order = $columns[$request->input('order.0.column')] ?? 'id';
      $dir = $request->input('order.0.dir') ?? 'desc';

      if (empty($request->input('search.value'))) {
        $PsbPesertaOnline = $query->offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
        $totalFiltered = $totalData;
      } else {
        $search = $request->input('search.value');

        $query->where(function ($q) use ($search) {
          $q->where('id', 'LIKE', "%{$search}%")
            ->orWhere('nama', 'LIKE', "%{$search}%")
            ->orWhere('no_pendaftaran', 'LIKE', "%{$search}%");
        });

        $totalFiltered = (clone $query)->count();

        $PsbPesertaOnline = $query->offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
      }

      $data = [];

      if (!empty($PsbPesertaOnline)) {
        // providing a dummy id instead of database ids
        $ids = $start;

        foreach ($PsbPesertaOnline as $row) {
          $bukti = PsbBuktiPembayaran::where('psb_peserta_id', $row->id)
            ->orderBy('status', 'desc')
            ->orderByRaw("CASE WHEN bukti IS NOT NULL AND bukti != '' THEN 1 ELSE 0 END DESC")
            ->orderBy('id', 'desc')
            ->first();
          $walisan = PsbWaliPesertum::where('psb_peserta_id', $row->id)->first();
          $bukti_bayar = 0;
          $tanggal_bayar = '';
          if ($bukti) {
            $bukti_bayar = $bukti->status;
            // Jika status masih 0 (belum bayar) tetapi file bukti sudah ada, otomatis anggap Telah Diterima (1)
            if ((int) $bukti_bayar === 0 && !empty($bukti->bukti)) {
              $bukti_bayar = 1;
            }
            $tanggal_bayar = !empty($bukti->created_at) ? date('d-m-Y', strtotime($bukti->created_at)) : '';
          }
          $nestedData['id'] = $row->id;
          $nestedData['fake_id'] = ++$ids;
          $nestedData['no_pendaftaran'] = $row->no_pendaftaran . '';
          $nestedData['no_wa'] = $walisan->no_hp ?? '-';
          $nestedData['pengumuman_warning'] = $row->warning_pembayaran_wa . '';
          $nestedData['nama'] = $row->nama ?? '';
          $nestedData['ttl'] = 'TD : ' . date('d-m-Y', strtotime($row->created_at)) . ' <br /> TB : ' . $tanggal_bayar;
          $nestedData['bayar'] = $bukti_bayar;
          $nestedData['bukti'] = $bukti ? ($bukti->bukti ?? '') : '';
          $nestedData['pengumuman_validasi_wa'] = $row->pengumuman_validasi_wa;
          $data[] = $nestedData;
        }
      }

      return response()->json([
        'draw' => intval($request->input('draw')),
        'recordsTotal' => intval($totalData),
        'recordsFiltered' => intval($totalFiltered),
        'code' => 200,
        'data' => $data,
      ]);
    }
  }
  public function edit_validasi($id)
  {
    $validasi = PsbBuktiPembayaran::where('psb_peserta_id', $id);
    if ($validasi->count() == 0) {
      $array = [];
    } else {
      $array = $validasi->first();
    }
    return response()->json($array);
  }
  public function store_validasi(Request $request)
  {
    //
    $id = $request->id;

    if ($id) {
      // update the value
      $PsbBuktiPembayaran = PsbBuktiPembayaran::updateOrCreate(
        ['id' => $id],
        [
          'bank' => $request->bank,
          'no_rekening' => $request->no_rekening,
          'atas_nama' => $request->atas_nama,
          'status' => $request->status,
          'psb_peserta_id' => $request->psb_peserta_id,
        ]
      );
      if ($request->status == '2') {
        $peserta = PsbPesertaOnline::where('id', $request->psb_peserta_id)->first();
        $walisan = PsbWaliPesertum::where('psb_peserta_id', $request->psb_peserta_id)->first();
        $user = UserPsb::where('no_pendaftaran', $peserta->no_pendaftaran)->first();
        $template_pesan = TemplatePesan::where('status', 1)->first();

        $pesan = str_replace('{{nama}}', $peserta->nama, $template_pesan->pesan);
        $pesan = str_replace('{{tanggal_validasi}}', date('Y-m-d H:i:s', $peserta->tanggal_validasi), $pesan);
        $pesan = str_replace('{{no_test}}', $peserta->no_test, $pesan);
        $pesan = str_replace('{{username}}', $user->username, $pesan);
        $pesan = str_replace('{{password}}', $user->password_ori, $pesan);

        $data['no_wa'] = $request->no_hp;
        $data['no_hp'] = $walisan->no_hp;

        Helpers_wa::send_wa($data);
      }

      // user updated
      return response()->json('Updated');
    } else {
      // create new one if email is unique
      //$userEmail = User::where('email', $request->email)->first();

      $PsbBuktiPembayaran = PsbBuktiPembayaran::updateOrCreate(
        ['id' => $id],
        [
          'bank' => $request->bank,
          'no_rekening' => $request->no_rekening,
          'atas_nama' => $request->atas_nama,
          'status' => $request->status,
          'psb_peserta_id' => $request->psb_peserta_id,
        ]
      );
      if ($PsbBuktiPembayaran) {
        if ($request->status == '2') {
          $peserta = PsbPesertaOnline::where('id', $request->psb_peserta_id)->first();
          $walisan = PsbWaliPesertum::where('psb_peserta_id', $request->psb_peserta_id)->first();
          $user = UserPsb::where('no_pendaftaran', $peserta->no_pendaftaran)->first();
          $template_pesan = TemplatePesan::where('status', 1)->first();

          $pesan = str_replace('{{nama}}', $peserta->nama, $template_pesan->pesan);
          $pesan = str_replace('{{tanggal_validasi}}', date('Y-m-d H:i:s', $peserta->tanggal_validasi), $pesan);
          $pesan = str_replace('{{no_test}}', $peserta->no_test, $pesan);
          $pesan = str_replace('{{username}}', $user->username, $pesan);
          $pesan = str_replace('{{password}}', $user->password_ori, $pesan);

          $data['no_wa'] = $request->no_hp;
          $data['no_hp'] = $walisan->no_hp;

          Helpers_wa::send_wa($data);
        }
        // user created
        return response()->json('Created');
      } else {
        return response()->json('Failed Create Academic');
      }
    }
  }
  /**
   * Show the form for creating a new resource.
   */
  public function create()
  {
    //
    $title = 'Psb';
    $indexed = $this->indexed;
    $provinsi = ProvinsiTbl::all();
    return view('admin.psb.create', compact('title', 'indexed', 'provinsi'));
  }

  /**
   * Store a newly created resource in storage.
   */

  public function validation(Request $request)
  {
    $no_hp = $request->no_hp;
    //cek no_hp sudah terdaftar pada sistem
    $array = [];
    $cek_hp = UserPsb::where('no_hp', $no_hp)->count();
    $hitung = 0;
    //cek umur peserta > 5 dan  < 12 tahun
    $tanggal_lahir = $request->tanggal_lahir;
    $dob = new DateTime($tanggal_lahir);
    $today = new DateTime('today');
    $year = $dob->diff($today)->y;
    $month = $dob->diff($today)->m;
    $day = $dob->diff($today)->d;
    //echo "Age is"." ".$year."year"." ",$month."months"." ".$day."days";
    if ($year < 5 || $year >= 13) {
      $array[] = [
        'code' => 2,
        'status' => 'error',
        'msg' => 'Usia minimal 5 tahun dan maksimal 12 tahun',
      ];
      //echo json_encode($array);
      $hitung++;
    }

    $nama = $request->nama_lengkap;
    $jenis_kelamin = $request->jenis_kelamin;
    $nik = $request->nik;
    $int_tanggal_lahir = strtotime($tanggal_lahir);
    $peserta = PsbPesertaOnline::where([
      'nama' => $nama,
      'tanggal_lahir' => strtotime($tanggal_lahir),
      'jenis_kelamin' => $jenis_kelamin,
      'nik' => $nik,
    ])->count();

    if ($peserta > 0) {
      $array[] = [
        'code' => 3,
        'status' => 'error',
        'msg' => 'Calon Santri sudah pernah di daftarkan',
      ];
      //echo json_encode($array);
      $hitung++;
    }
    if ($hitung > 0) {
      echo json_encode($array);
    } else {
      $array[] = [
        'code' => 0,
        'status' => 'success',
        'msg' => '',
      ];
      echo json_encode($array);
    }
  }
  public function store(Request $request)
  {
    //
    $gelombang = PsbGelombang::where('pmb_online', 1)->first();
    $user = new UserPsb();
    $tahunAjaran = TahunAjaran::where('id',$gelombang->tahun)->first();
    $user->nik = $request->nik;
    $user->nama = $request->nama_lengkap;
    $user->tanggal_lahir = strtotime($request->tanggal_lahir);
    $user->alamat = $request->alamat;
    $user->prov_id = $request->provinsi;
    $user->city_id = $request->kota;
    $user->kecamatan = $request->kecamatan;
    $user->kelurahan = $request->kelurahan;
    $user->kode_pos = $request->kode_pos;
    $user->no_hp = $request->no_hp;
    $username = '';
    if ($user->save()) {
      $nama = $request->nama_lengkap;
      $tgl_lahir = $request->tanggal_lahir;
      $id = $user->id;
      $get_id_pendaftar = (PsbPesertaOnline::where('gelombang_id',$gelombang->id)->orderBy('id_pendaftar','desc')->limit(1)->first()->id_pendaftar) + 1;
      $new_user = UserPsb::find($id);
      $str_id = "";
      if(strlen($get_id_pendaftar) == 1){
          $str_id = "00" . $get_id_pendaftar;
      }elseif(strlen($get_id_pendaftar) == 2){
          $str_id = "0" . $get_id_pendaftar;
      }else{
          $str_id = (string)$get_id_pendaftar;
      }
      $tahun_lahir = date('Y', strtotime($tgl_lahir));
      $new_nama = substr($nama,0,3);
      $nama_panggilan = explode(" ",$nama);
      $tanggal = date('dm',strtotime($tgl_lahir));
      $new_tanggal = date('d-m-Y',strtotime($tgl_lahir));

      //create username and password
      $username = $nama_panggilan[0] . "_" . $str_id;
      $password = $new_tanggal;
      $no_pendaftaran = "RF.ppatq." . $str_id . "." . substr($tahunAjaran->akhir, -2);

      $user->username = $username;
      $user->password = md5($password);
      $user->password_ori = $password;
      $user->no_pendaftaran = $no_pendaftaran;
      if ($user->save()) {
        //kirim pesan wa disini
        $pesan = "*Pesan ini dikirim dari sistem PSB PPATQ-RF*

Selamat
nama : " . $nama . "
no pendaftaran : " . $no_pendaftaran . "

telah terdaftar pada web sebagai peserta test seleksi  Peserta Didik Baru PPATQ Radlatul Falah Pati

Silahkan catat username dan password di bawah ini untuk dapat mengubah dan melengkapi data

username : " . $username . "
password : " . $password . "

Selanjutnya silahkan login di sistem dan melaporkan pembayaran Uang pendaftaran di rekening

BSI. 7141299818 a/n
PONPES ANAK TAHFIDZUL QUR'AN RF
melalui psb.ppatq-rf.id menu Pembayaran dan juga dapat melakukan pengkinian data - dokumen pelengkap.

terimakasih


#simpanWA_ini";
        $data['no_wa'] = $request->no_hp;
        $data['pesan'] = $pesan;

        Helpers_wa::send_wa($data);
      }

      $data = new PsbPesertaOnline();
      $data->nik = $request->nik;
      $data->nama = $request->nama_lengkap;
      $data->nama_panggilan = $request->nama_panggilan;
      $data->jenis_kelamin = $request->jenis_kelamin;
      $data->tempat_lahir = $request->tempat_lahir;
      $data->tanggal_lahir = strtotime($request->tanggal_lahir);
      $data->usia_bulan = $request->usia_bulan;
      $data->usia_tahun = $request->usia_tahun;
      $data->jumlah_saudara = $request->jumlah_saudara;
      $data->anak_ke = $request->anak_ke;
      if ($request->has('keterkaitan_saudara')) {
        $data->keterkaitan_saudara = $request->keterkaitan_saudara ?? 'tidak_ada';
        $data->saudara_id = $request->saudara_id ?: null;
        $data->nama_saudara = $request->nama_saudara;
        $data->kelas_saudara = $request->kelas_saudara;
        $data->tahun_lulus_saudara = $request->tahun_lulus_saudara;
      }
      if ($request->has('sumber_informasi')) {
        $data->sumber_informasi = $request->sumber_informasi;
        $data->sumber_informasi_keterangan = $request->sumber_informasi_keterangan;
      }
      $data->alamat = $request->alamat;
      $data->prov_id = $request->provinsi;
      $data->kota_id = $request->kota;
      $data->kecamatan = $request->kecamatan;
      $data->kelurahan = $request->kelurahan;
      $data->kode_pos = $request->kode_pos;
      $data->gelombang_id = $gelombang->id;
      $data->no_pendaftaran = $no_pendaftaran;
      $data->id_pendaftar = $get_id_pendaftar;
      $data->input_by = 2;
      $data->user_id = $id;
      if ($data->save()) {
        $walsan = new PsbWaliPesertum();
        $walsan->nama_ayah = $request->nama_ayah;
        $walsan->nama_ibu = $request->nama_ibu;
        $walsan->pendidikan_ayah = $request->pendidikan_ayah;
        $walsan->pendidikan_ibu = $request->pendidikan_ibu;
        $walsan->pekerjaan_ayah = $request->pekerjaan_ayah;
        $walsan->pekerjaan_ibu = $request->pekerjaan_ibu;
        $walsan->alamat_ayah = $request->alamat_ayah;
        $walsan->alamat_ibu = $request->alamat_ibu;
        $walsan->no_hp = $request->no_hp;
        $walsan->no_telp = $request->no_telp;
        $walsan->psb_peserta_id = $data->id;
        $walsan->save();

        $sekolahAsal = new PsbSekolahAsal();
        $sekolahAsal->jenjang = $request->jenjang;
        $sekolahAsal->kelas = $request->kelas;
        $sekolahAsal->nama_sekolah = $request->nama_sekolah;
        $sekolahAsal->nss = $request->nss;
        $sekolahAsal->npsn = $request->npsn;
        $sekolahAsal->nisn = $request->nisn;
        $sekolahAsal->psb_peserta_id = $data->id;
        $sekolahAsal->save();

        $psb_seragam = new PsbSeragam();
        $psb_seragam->tinggi_badan = $request->tinggi_badan;
        $psb_seragam->berat_badan = $request->berat_badan;
        $psb_seragam->lingkar_dada = $request->lingkar_dada;
        $psb_seragam->lingkar_pinggul = $request->lingkar_pinggul;
        $psb_seragam->psb_peserta_id = $data->id;
        $psb_seragam->save();

        $array[] = [
          'code' => 0,
          'status' => 'Success',
          'username' => $username,
          'password' => $password,
          'id' => $data->id,
          'msg' => '',
        ];
        echo json_encode($array);
      } else {
        $array[] = [
          'code' => 1,
          'status' => 'Error',
          'msg' => '',
        ];
        echo json_encode($array);
      }
    }
  }

  /**
   * Display the specified resource.
   */
  public function show(string $id = "")
  {
    //
    $provinsi = ProvinsiTbl::all();
    $psb_peserta = PsbPesertaOnline::find($id);
    $var['santri_photo'] = asset('assets/img/avatars/1.png');
    $title = 'santri';
    $var['psb_peserta'] = $psb_peserta;
    $psb_wali = PsbWaliPesertum::where('psb_peserta_id', $psb_peserta->id)->first();
    $psb_asal = PsbSekolahAsal::where('psb_peserta_id', $psb_peserta->id)->first();
    $psb_seragam = PsbSeragam::where('psb_peserta_id', $psb_peserta->id)->first();
    $berkas_pendukung = PsbBerkasPendukung::where('psb_peserta_id', $psb_peserta->id);
    $foto = 'https://payment.ppatq-rf.id/assets/images/user.png';
    if ($berkas_pendukung->count() > 0 && !empty($berkas_pendukung->first()->file_photo)) {
      $foto = 'https://psb.ppatq-rf.id/assets/images/upload/foto_casan/' . $berkas_pendukung->first()->file_photo;
    }
    $kota = '';
    if (!empty($psb_peserta->prov_id)) {
      $kota = KotaKabTbl::where('id_provinsi', $psb_peserta->prov_id)->get();
    }
    $kecamatan = '';
    if (!empty($psb_peserta->kota_id) && !empty($psb_peserta->kecamatan)) {
      $kecamatan = KecamatanTbl::where('id_provinsi', $psb_peserta->prov_id)
        ->where('id_kota_kab', $psb_peserta->kota_id)
        ->get();
    }
    $kelurahan = '';
    if (!empty($psb_peserta->kota_id) && !empty($psb_peserta->kecamatan) && !empty($psb_peserta->kelurahan)) {
      $kelurahan = KelurahanTbl::where('id_provinsi', $psb_peserta->prov_id)
        ->where('id_kota_kab', $psb_peserta->kota_id)
        ->where('id_kecamatan', $psb_peserta->kecamatan)
        ->get();
    }
    $berkas = $berkas_pendukung->first();

    $var['menu'] = ['edit_data_diri', 'edit_wali', 'edit_asal', 'edit_berkas'];
    return view(
      'admin.psb.show',
      compact(
        'psb_seragam',
        'kecamatan',
        'kelurahan',
        'title',
        'var',
        'provinsi',
        'psb_peserta',
        'psb_wali',
        'psb_asal',
        'kota',
        'foto',
        'berkas'
      )
    );
  }
  public function berkas_pendukung(string $id)
  {
    $view_tab = 'berkas_pendukung';
    $provinsi = Province::all();
    $psb_peserta = PsbPesertaOnline::find($id);
    $var['santri_photo'] = asset('assets/img/avatars/1.png');
    $title = 'santri';
    $var['psb_peserta'] = $psb_peserta;
    $psb_wali = PsbWaliPesertum::where('psb_peserta_id', $psb_peserta->id)->first();
    $psb_asal = PsbSekolahAsal::where('psb_peserta_id', $psb_peserta->id)->first();
    $psb_seragam = PsbSeragam::where('psb_peserta_id', $psb_peserta->id)->first();
    $berkas_pendukung = PsbBerkasPendukung::where('psb_peserta_id', $psb_peserta->id);
    $foto = 'https://payment.ppatq-rf.id/assets/images/user.png';
    if ($berkas_pendukung->count() > 0 && !empty($berkas_pendukung->first()->file_photo)) {
      $foto = 'https://psb.ppatq-rf.id/assets/images/upload/foto_casan/' . $berkas_pendukung->first()->file_photo;
    }
    $kota = '';
    if (!empty($psb_peserta->prov_id)) {
      $kota = City::where('prov_id', $psb_peserta->prov_id)->get();
    }
    $berkas = $berkas_pendukung->first();

    $var['menu'] = ['edit_data_diri', 'edit_wali', 'edit_asal', 'edit_berkas'];
    return view(
      'admin.psb.show',
      compact(
        'psb_seragam',
        'title',
        'var',
        'provinsi',
        'psb_peserta',
        'psb_wali',
        'psb_asal',
        'kota',
        'foto',
        'berkas',
        'view_tab'
      )
    );
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(string $id)
  {
    //
    echo $id;
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, string $id)
  {
    //
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(string $id)
  {
    //
    $academic = PsbPesertaOnline::where('id', $id)->delete();
  }

  public function update_data_pribadi(Request $request)
  {
    $id = $request->id;
    $data = PsbPesertaOnline::find($id);
    $data->nik = $request->nik;
    $data->nama = $request->nama;
    $data->nama_panggilan = $request->nama_panggilan;
    $data->jenis_kelamin = $request->jenis_kelamin;
    $data->tempat_lahir = $request->tempat_lahir;
    $data->tanggal_lahir = strtotime($request->tanggal_lahir);
    $data->usia_bulan = $request->usia_bulan;
    $data->usia_tahun = $request->usia_tahun;
    $data->jumlah_saudara = $request->jumlah_saudara;
    $data->anak_ke = $request->anak_ke;
    if ($request->has('keterkaitan_saudara')) {
      $data->keterkaitan_saudara = $request->keterkaitan_saudara ?? 'tidak_ada';
      $data->saudara_id = $request->saudara_id ?: null;
      $data->nama_saudara = $request->nama_saudara;
      $data->kelas_saudara = $request->kelas_saudara;
      $data->tahun_lulus_saudara = $request->tahun_lulus_saudara;
    }
    if ($request->has('sumber_informasi')) {
      $data->sumber_informasi = $request->sumber_informasi;
      $data->sumber_informasi_keterangan = $request->sumber_informasi_keterangan;
    }
    $data->alamat = $request->alamat;
    $data->prov_id = $request->provinsi;
    $data->kota_id = $request->kota;
    $data->kecamatan = $request->kecamatan;
    $data->kelurahan = $request->kelurahan;
    $data->kode_pos = $request->kode_pos;
    $data->user_id = $id;
    if ($data->save()) {
      $psb_wali_id = $request->psb_wali_id;
      $walsan = PsbWaliPesertum::find($psb_wali_id);
      $walsan->no_hp = $request->no_hp;
      $walsan->save();

      if ($request->file('photos')) {
        $photo = $request->file('photos');
        $filename = date('YmdHis') . $photo->getClientOriginalName();
        $kompres = Image::make($photo)
          ->resize(400, null, function ($constraint) {
            $constraint->aspectRatio();
          })
          ->save('assets/images/upload/foto_casan/' . $filename);
        if ($kompres) {
          //$file = $request->file->store('public/assets/img/upload/photo');
          $cek = PsbBerkasPendukung::where('psb_peserta_id', $id);
          if ($cek->count() > 0) {
            $cek = $cek->first();
            $psbBerkasPendukung = PsbBerkasPendukung::find($cek->id);
            $psbBerkasPendukung->file_photo = $filename;
            $psbBerkasPendukung->save();
          } else {
            $psbBerkasPendukung = new PsbBerkasPendukung();
            $psbBerkasPendukung->file_photo = $filename;
            $psbBerkasPendukung->psb_peserta_id = $id;
            $psbBerkasPendukung->save();
          }
          $array[] = [
            'code' => 1,
            'status' => 'Success',
            'msg' => 'Data Berhasil Disimpan',
            'photo' => $filename,
          ];
          echo json_encode($array);
        }
      } else {
        $array[] = [
          'code' => 1,
          'status' => 'Success',
          'msg' => 'Data Berhasil Disimpan',
        ];
        echo json_encode($array);
      }
    } else {
      $array[] = [
        'code' => 0,
        'status' => 'Error',
        'msg' => 'Data Gagal Disimpan',
      ];
      echo json_encode($array);
    }
  }
  public function update_data_walsan(Request $request)
  {
    $psb_wali_id = $request->psb_wali_id;
    $walsan = PsbWaliPesertum::find($psb_wali_id);
    $walsan->nama_ayah = $request->nama_ayah;
    $walsan->nama_ibu = $request->nama_ibu;
    $walsan->pendidikan_ayah = $request->pendidikan_ayah;
    $walsan->pendidikan_ibu = $request->pendidikan_ibu;
    $walsan->pekerjaan_ayah = $request->pekerjaan_ayah;
    $walsan->pekerjaan_ibu = $request->pekerjaan_ibu;
    $walsan->alamat_ayah = $request->alamat_ayah;
    $walsan->alamat_ibu = $request->alamat_ibu;
    $walsan->no_telp = $request->no_telp;
    if ($walsan->save()) {
      $array[] = [
        'code' => 1,
        'status' => 'Success',
        'msg' => 'Data Berhasil Disimpan',
      ];
      echo json_encode($array);
    } else {
      $array[] = [
        'code' => 0,
        'status' => 'Error',
        'msg' => 'Data Gagal Disimpan',
      ];
      echo json_encode($array);
    }
  }
  public function update_data_asal_sekolah(Request $request)
  {
    $id = $request->psb_asal_sekolah;

    $id_peserta = $request->id_peserta;
    $sekolahAsal = PsbSekolahAsal::find($id);
    $sekolahAsal->jenjang = $request->jenjang;
    $sekolahAsal->kelas = $request->kelas;
    $sekolahAsal->nama_sekolah = $request->nama_sekolah;
    $sekolahAsal->nss = $request->nss;
    $sekolahAsal->npsn = $request->npsn;
    $sekolahAsal->nisn = $request->nisn;
    $seragam = PsbSeragam::where('psb_peserta_id', $id_peserta);
    if ($seragam->count() > 0) {
      $id_seragam = $seragam->first()->id;
      $psb_seragam = PsbSeragam::find($id_seragam);
      $psb_seragam->tinggi_badan = $request->tinggi_badan;
      $psb_seragam->berat_badan = $request->berat_badan;
      $psb_seragam->lingkar_dada = $request->lingkar_dada;
      $psb_seragam->lingkar_pinggul = $request->lingkar_pinggul;
      $psb_seragam->save();
    } else {
      $psb_seragam = new PsbSeragam();
      $psb_seragam->tinggi_badan = $request->tinggi_badan;
      $psb_seragam->berat_badan = $request->berat_badan;
      $psb_seragam->lingkar_dada = $request->lingkar_dada;
      $psb_seragam->lingkar_pinggul = $request->lingkar_pinggul;
      $psb_seragam->psb_peserta_id = $id_peserta;
      $psb_seragam->save();
    }

    if ($sekolahAsal->save()) {
      $array[] = [
        'code' => 1,
        'status' => 'Success',
        'msg' => 'Data Berhasil Disimpan',
      ];
      echo json_encode($array);
    } else {
      $array[] = [
        'code' => 0,
        'status' => 'Error',
        'msg' => 'Data Gagal Disimpan',
      ];
      echo json_encode($array);
    }
  }
  public function update_data_berkas(Request $request)
  {
    $id = $request->id;
    $updatedSumber = false;
    if ($request->has('sumber_informasi')) {
      $peserta = PsbPesertaOnline::find($id);
      if ($peserta) {
        $peserta->sumber_informasi = $request->sumber_informasi;
        $peserta->sumber_informasi_keterangan = $request->sumber_informasi_keterangan;
        $peserta->save();
        $updatedSumber = true;
      }
    }
    $request->validate([
      'kk' => [File::types(['jpg', 'jpeg', 'png', 'pdf'])],
      'ktp' => [File::types(['jpg', 'jpeg', 'png', 'pdf'])],
      'rapor' => [File::types(['jpg', 'jpeg', 'png', 'pdf'])],
      'akta' => [File::types(['jpg', 'jpeg', 'png', 'pdf'])],
    ]);
    $nama_file = ['kk', 'ktp', 'rapor', 'akta'];
    $array = [];
    foreach ($nama_file as $value) {
      if ($request->file($value)) {
        $file = $request->file($value);
        $ekstensi = $file->extension();
        if (strtolower($ekstensi) == 'jpg' || strtolower($ekstensi) == 'png' || strtolower($ekstensi) == 'jpeg') {
          $filename = date('YmdHis') . $file->getClientOriginalName();
          $kompres = Image::make($file)
            ->resize(800, null, function ($constraint) {
              $constraint->aspectRatio();
            })
            ->save('assets/images/upload/file_' . $value . '/' . $filename);
        } else {
          $filename = date('YmdHis') . $file->getClientOriginalName();
          $file->move('assets/images/upload/file_' . $value . '/', $filename);
        }
        $cek = PsbBerkasPendukung::where('psb_peserta_id', $id);
        if ($cek->count() > 0) {
          $cek = $cek->first();
          $psbBerkasPendukung = PsbBerkasPendukung::find($cek->id);
          if ($value == 'kk') {
            $psbBerkasPendukung->file_kk = $filename;
          } elseif ($value == 'ktp') {
            $psbBerkasPendukung->file_ktp = $filename;
          } elseif ($value == 'rapor') {
            $psbBerkasPendukung->file_rapor = $filename;
          } elseif ($value == 'akta') {
            $psbBerkasPendukung->file_akta = $filename;
          }
          $psbBerkasPendukung->save();
        } else {
          $psbBerkasPendukung = new PsbBerkasPendukung();
          if ($value == 'kk') {
            $psbBerkasPendukung->file_kk = $filename;
          } elseif ($value == 'ktp') {
            $psbBerkasPendukung->file_ktp = $filename;
          } elseif ($value == 'rapor') {
            $psbBerkasPendukung->file_rapor = $filename;
          } elseif ($value == 'akta') {
            $psbBerkasPendukung->file_akta = $filename;
          }
          $psbBerkasPendukung->psb_peserta_id = $id;
          $psbBerkasPendukung->save();
        }
        $array[] = [
          'code' => 1,
          'status' => 'Success',
          'msg' => 'Data Berhasil Disimpan',
          'location' => $value,
          'ekstensi' => strtolower($ekstensi),
          'photo' => $filename,
        ];
      }
    }
    if (empty($array) && $updatedSumber) {
      $array[] = [
        'code' => 1,
        'status' => 'Success',
        'msg' => 'Data Berhasil Disimpan',
      ];
    }
    echo json_encode($array);
  }
  public function search_santri_aktif(Request $request)
  {
    $q = $request->q ?? $request->term ?? '';
    $data = [];
    if (strlen($q) >= 2) {
      $santri = \App\Models\Santri::whereNull('deleted_at')
        ->where(function ($query) use ($q) {
          $query->where('nama', 'LIKE', "%{$q}%")
                ->orWhere('no_induk', 'LIKE', "%{$q}%");
        })
        ->limit(15)
        ->get();

      foreach ($santri as $row) {
        $photo = !empty($row->photo)
          ? asset('assets/img/upload/photo/' . $row->photo)
          : asset('assets/img/avatars/1.png');
        $data[] = [
          'id' => $row->id,
          'no_induk' => $row->no_induk,
          'nama' => $row->nama,
          'kelas' => $row->kelas ?? '-',
          'photo' => $photo,
        ];
      }
    }
    return response()->json($data);
  }
  public function search_santri_alumni(Request $request)
  {
    $q = $request->q ?? $request->term ?? '';
    $data = [];
    if (strlen($q) >= 2) {
      $alumni = \App\Models\TbAlumniSantriDetail::where(function ($query) use ($q) {
          $query->where('nama', 'LIKE', "%{$q}%")
                ->orWhere('no_induk', 'LIKE', "%{$q}%");
        })
        ->limit(15)
        ->get();

      foreach ($alumni as $row) {
        $photo = !empty($row->photo)
          ? asset('assets/img/upload/photo/' . $row->photo)
          : asset('assets/img/avatars/1.png');
        $data[] = [
          'id' => $row->id,
          'no_induk' => $row->no_induk,
          'nama' => $row->nama,
          'kelas' => $row->kelas ?? '-',
          'tahun_lulus' => $row->tahun_lulus ?? '',
          'photo' => $photo,
        ];
      }
    }
    return response()->json($data);
  }
  public function get_kota(Request $request)
  {
    $id = $request->prov_id;
    $get_kota = KotaKabTbl::where('id_provinsi', $id)->get();
    echo json_encode($get_kota);
  }
  public function get_kecamatan(Request $request)
  {
    $id_provinsi = $request->prov_id;
    $id_kota = $request->kota_id;
    $get_kecamatan = KecamatanTbl::where('id_provinsi', $id_provinsi)
      ->where('id_kota_kab', $id_kota)
      ->get();
    echo json_encode($get_kecamatan);
  }
  public function get_kelurahan(Request $request)
  {
    $id_provinsi = $request->prov_id;
    $id_kota = $request->kota_id;
    $id_kecamatan = $request->kecamatan_id;
    $get_kelurahan = KelurahanTbl::where('id_provinsi', $id_provinsi)
      ->where('id_kota_kab', $id_kota)
      ->where('id_kecamatan', $id_kecamatan)
      ->get();
    echo json_encode($get_kelurahan);
  }
  public function generate_password()
  {
    // -- Generate Password--
    // $user = UserPsb::all();
    // foreach ($user as $row) {
    //   $psb_peserta = PsbPesertaOnline::where('no_pendaftaran', $row->username);
    //   //echo $psb_peserta->toSql() . 'RF.ppatq.011.23';
    //   if ($psb_peserta->count() > 0) {
    //     $psb_peserta = $psb_peserta->first();
    //     $update_user = UserPsb::find($row->id);
    //     $tahun = date('Y', $psb_peserta->tanggal_lahir);
    //     $bt = date('dm', $psb_peserta->tanggal_lahir);
    //     $nama = substr($psb_peserta->nama, 0, 3);
    //     $update_user->password_ori = $tahun . $nama . $bt;
    //     if ($update_user->save()) {
    //       echo 'berhasil';
    //       echo '<br />';
    //     }
    //   }
    // }
    // -- Generate id pendaftar --
    $gelombang = PsbGelombang::where('pmb_online',1)->first();
    $tahunAjaran = TahunAjaran::where('id',$gelombang->tahun)->first();
    $peserta = PsbPesertaOnline::where('gelombang_id',$gelombang->id)->where('id_pendaftar',0)->orderBy('id','asc')->get();
    $last = PsbPesertaOnline::where('gelombang_id',$gelombang->id)->where('id_pendaftar','<>','0')->orderBy('id_pendaftar','desc')->first()->id_pendaftar;
    echo "id terakhir : " . $last . "<br />";

    foreach($peserta as $row){
      $id_pendaftar = ++$last;
      $str_id = "";
      if(strlen($id_pendaftar) == 1){
          $str_id = "00" . $id_pendaftar;
      }elseif(strlen($id_pendaftar) == 2){
          $str_id = "0" . $id_pendaftar;
      }else{
          $str_id = (string)$id_pendaftar;
      }
      $no_pendaftaran = "RF.ppatq." . $str_id . "." . substr($tahunAjaran->akhir, -2);
      $password = date('d-m-Y', $row->tanggal_lahir);
      $new_peserta = PsbPesertaOnline::find($row->id);
      $new_peserta->no_pendaftaran = $no_pendaftaran;
      $new_peserta->id_pendaftar = $id_pendaftar;
      $new_peserta->save();
      //yanuar athalarik tidak ketemu

      $user = UserPsb::where('nama',$row->nama);
      $status = "tidak ketemu";
      if($user->count() > 0){
        $user = $user->first();
        $new_user = UserPsb::find($user->id);
        $new_user->no_pendaftaran = $no_pendaftaran;
        $new_user->password = md5($password);
        $new_user->password_ori = $password;
        $new_user->save();
        $status = "ketemu";
      }
      //

      echo $row->nama . " " . $id_pendaftar . " " . $no_pendaftaran . " - " . $password . " --- " . $status . "<br />";

    }
  }
  public function ujian(Request $request)
  {
    if (empty($request->input('length'))) {
      $title = 'Ujian';
      $indexed = $this->indexed2;
      $pesan = TemplatePesan::where('status', 1)->first();
      $psb_peserta = PsbPesertaOnline::where('status', 2)
        ->whereNotNull('no_test')
        ->get();
      foreach ($psb_peserta as $row) {
        $update_peserta = PsbPesertaOnline::find($row->id);
        $pecah = explode('.', $row->no_pendaftaran);
        $update_peserta->no_test = $pecah[2];
        $update_peserta->save();
      }
      return view('admin.psb.ujian', compact('title', 'indexed', 'pesan'));
    } else {
      $columns = [
        1 => 'id',
        2 => 'no_pendaftaran',
        3 => 'nama',
        4 => 'ttl',
        5 => 'bayar',
      ];

      $search = [];

      $totalData = PsbPesertaOnline::count();

      $totalFiltered = $totalData;

      $limit = $request->input('length');
      $start = $request->input('start');
      $order = $columns[$request->input('order.0.column')];
      $dir = $request->input('order.0.dir');

      if (empty($request->input('search.value'))) {
        $PsbPesertaOnline = PsbPesertaOnline::where('status', 2)
          ->offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
      } else {
        $search = $request->input('search.value');

        $PsbPesertaOnline = PsbPesertaOnline::where('status', 2)
          ->where(function ($query) use ($search) {
            $query
              ->where('id', 'LIKE', "%{$search}%")
              ->orWhere('nama', 'LIKE', "%{$search}%")
              ->orWhere('no_pendaftaran', 'LIKE', "%{$search}%");
          })
          ->offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();

        $totalFiltered = PsbPesertaOnline::where('status', 2)
          ->where('jabatan_new', 12)
          ->where(function ($query) use ($search) {
            $query
              ->where('id', 'LIKE', "%{$search}%")
              ->orWhere('nama', 'LIKE', "%{$search}%")
              ->orWhere('no_pendaftaran', 'LIKE', "%{$search}%");
          })
          ->count();
      }

      $data = [];

      if (!empty($PsbPesertaOnline)) {
        // providing a dummy id instead of database ids
        $ids = $start;

        foreach ($PsbPesertaOnline as $row) {
          $bukti_bayar = 0;
          $bukti = PsbBuktiPembayaran::where('psb_peserta_id', $row->id);
          if ($bukti->count() > 0) {
            $bukti_bayar = $bukti->first()->status;
          }
          $nestedData['id'] = $row->id;
          $nestedData['fake_id'] = ++$ids;
          $nestedData['no_pendaftaran'] = $row->no_pendaftaran . '';
          $nestedData['nama'] = $row->nama ?? '';
          $nestedData['ttl'] = $row->tempat_lahir . ', ' . date('d-m-Y', $row->tanggal_lahir) . '';
          $nestedData['bayar'] = $bukti_bayar;
          $data[] = $nestedData;
        }
      }

      if ($data) {
        return response()->json([
          'draw' => intval($request->input('draw')),
          'recordsTotal' => intval($totalData),
          'recordsFiltered' => intval($totalFiltered),
          'code' => 200,
          'data' => $data,
        ]);
      } else {
        return response()->json([
          'message' => 'Internal Server Error',
          'code' => 500,
          'data' => [],
        ]);
      }
    }
  }
  private function getDefaultWaPsbTemplate(): string
  {
    return "*Pesan ini dikirim dari sistem PSB PPATQ-RF*\n\n" .
      "Selamat\n" .
      "nama : {{nama}}\n" .
      "no pendaftaran : {{no_pendaftaran}}\n\n" .
      "telah terdaftar pada web sebagai peserta test seleksi  Peserta Didik Baru PPATQ Radlatul Falah Pati\n\n" .
      "Silahkan catat username dan password di bawah ini untuk dapat mengubah dan melengkapi data\n\n" .
      "username : {{username}}\n" .
      "password : {{password}}\n\n" .
      "Selanjutnya silahkan login di sistem dan melaporkan pembayaran Uang pendaftaran di rekening\n\n" .
      "BSI. 7141299818 a/n\n" .
      "PONPES ANAK TAHFIDZUL QUR'AN RF\n" .
      "melalui psb.ppatq-rf.id menu Pembayaran dan juga dapat melakukan pengkinian data - dokumen pelengkap.\n\n" .
      "terimakasih\n\n\n" .
      "#simpanWA_ini";
  }

  public function template_pesan()
  {
    $title = 'Template Pesan WA';
    $pesanPsb = TemplatePesan::where('status', 2)->first();
    if (!$pesanPsb) {
      $pesanPsb = TemplatePesan::create([
        'pesan' => $this->getDefaultWaPsbTemplate(),
        'status' => 2,
      ]);
    }
    return view('admin.psb.template_pesan', compact('title', 'pesanPsb'));
  }

  public function statistik($id = null)
  {
    $title = 'Statistik PSB';
    $gelombangList = PsbGelombang::orderBy('id', 'desc')->get();

    if ($id === 'all') {
      $selectedGelombang = 'all';
    } elseif (!empty($id) && is_numeric($id)) {
      $selectedGelombang = (int) $id;
    } else {
      $latest = $gelombangList->first();
      $selectedGelombang = $latest ? $latest->id : 'all';
    }

    $baseQuery = function () use ($selectedGelombang) {
      $q = PsbPesertaOnline::query();
      if ($selectedGelombang !== 'all') {
        $q->where('gelombang_id', $selectedGelombang);
      }
      return $q;
    };

    // 1. KPI Summary & Gender
    $totalPendaftar = $baseQuery()->count();
    $lakiLaki = $baseQuery()->where('jenis_kelamin', 'L')->count();
    $perempuan = $baseQuery()->where('jenis_kelamin', 'P')->count();

    // 2. Pembayaran Status
    $sudahValidasi = $baseQuery()->whereExists(function ($q) {
      $q->select('id')
        ->from('psb_bukti_pembayaran')
        ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
        ->where('status', 2);
    })->count();

    $menungguValidasi = $baseQuery()->whereExists(function ($q) {
      $q->select('id')
        ->from('psb_bukti_pembayaran')
        ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
        ->where(function ($sub) {
          $sub->where('status', 1)
              ->orWhere(function ($f) {
                $f->whereNotNull('bukti')->where('bukti', '!=', '');
              });
        });
    })->whereNotExists(function ($q) {
      $q->select('id')
        ->from('psb_bukti_pembayaran')
        ->whereColumn('psb_bukti_pembayaran.psb_peserta_id', 'psb_peserta_online.id')
        ->where('status', 2);
    })->count();

    $belumBayar = max(0, $totalPendaftar - ($sudahValidasi + $menungguValidasi));

    // 3. Berkas Status
    $berkasLengkap = $baseQuery()->whereExists(function ($sub) {
      $sub->select('id')
        ->from('psb_berkas_pendukung')
        ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
        ->whereNull('psb_berkas_pendukung.deleted_at')
        ->whereNotNull('file_kk')->where('file_kk', '!=', '')
        ->whereNotNull('file_ktp')->where('file_ktp', '!=', '')
        ->whereNotNull('file_rapor')->where('file_rapor', '!=', '')
        ->whereNotNull('file_photo')->where('file_photo', '!=', '');
    })->count();

    $sudahBerkas = $baseQuery()->whereExists(function ($sub) {
      $sub->select('id')
        ->from('psb_berkas_pendukung')
        ->whereColumn('psb_berkas_pendukung.psb_peserta_id', 'psb_peserta_online.id')
        ->whereNull('psb_berkas_pendukung.deleted_at')
        ->where(function ($f) {
          $f->where(function ($x) { $x->whereNotNull('file_kk')->where('file_kk', '!=', ''); })
            ->orWhere(function ($x) { $x->whereNotNull('file_ktp')->where('file_ktp', '!=', ''); })
            ->orWhere(function ($x) { $x->whereNotNull('file_rapor')->where('file_rapor', '!=', ''); })
            ->orWhere(function ($x) { $x->whereNotNull('file_photo')->where('file_photo', '!=', ''); });
        });
    })->count();

    $berkasSebagian = max(0, $sudahBerkas - $berkasLengkap);
    $belumBerkas = max(0, $totalPendaftar - $sudahBerkas);

    // 4. Keterkaitan Saudara Kandung
    $saudaraAktif = $baseQuery()->where('keterkaitan_saudara', 'aktif')->count();
    $saudaraAlumni = $baseQuery()->where('keterkaitan_saudara', 'alumni')->count();
    $saudaraTidakAda = max(0, $totalPendaftar - ($saudaraAktif + $saudaraAlumni));

    // 5. Tren Pendaftar Per Tanggal
    $perTanggalRaw = DB::table('psb_peserta_online')
      ->whereNull('deleted_at')
      ->whereNotNull('created_at')
      ->where('created_at', '>', 0)
      ->when($selectedGelombang !== 'all', function ($q) use ($selectedGelombang) {
        $q->where('gelombang_id', $selectedGelombang);
      })
      ->select(DB::raw("DATE(FROM_UNIXTIME(created_at)) as tgl"), DB::raw('COUNT(*) as total'))
      ->groupBy('tgl')
      ->orderBy('tgl', 'asc')
      ->get();

    $tanggalLabels = [];
    $tanggalCounts = [];
    foreach ($perTanggalRaw as $row) {
      $tanggalLabels[] = date('d M Y', strtotime($row->tgl));
      $tanggalCounts[] = (int) $row->total;
    }

    // 6. Sumber Informasi Pendaftaran (Client Priority)
    $sumberRaw = DB::table('psb_peserta_online')
      ->whereNull('deleted_at')
      ->when($selectedGelombang !== 'all', function ($q) use ($selectedGelombang) {
        $q->where('gelombang_id', $selectedGelombang);
      })
      ->select('sumber_informasi', DB::raw('COUNT(*) as total'))
      ->groupBy('sumber_informasi')
      ->get();

    $sumberMap = [
      'saudara_keluarga_alumni' => 'Saudara / Keluarga / Alumni',
      'sosial_media' => 'Sosial Media',
      'website_resmi' => 'Website Resmi',
      'media_massa' => 'Media Massa',
      'lainnya' => 'Lainnya',
    ];
    $sumberCounts = [
      'Saudara / Keluarga / Alumni' => 0,
      'Sosial Media' => 0,
      'Website Resmi' => 0,
      'Media Massa' => 0,
      'Lainnya' => 0,
      'Belum Mengisi' => 0,
    ];
    foreach ($sumberRaw as $row) {
      $key = $sumberMap[$row->sumber_informasi] ?? 'Belum Mengisi';
      $sumberCounts[$key] += (int) $row->total;
    }

    $sumberLainnyaList = DB::table('psb_peserta_online')
      ->whereNull('deleted_at')
      ->when($selectedGelombang !== 'all', function ($q) use ($selectedGelombang) {
        $q->where('gelombang_id', $selectedGelombang);
      })
      ->where('sumber_informasi', 'lainnya')
      ->whereNotNull('sumber_informasi_keterangan')
      ->where('sumber_informasi_keterangan', '!=', '')
      ->select('sumber_informasi_keterangan', DB::raw('COUNT(*) as total'))
      ->groupBy('sumber_informasi_keterangan')
      ->orderBy('total', 'desc')
      ->limit(10)
      ->get();

    // 7. Top 10 Kota / Kabupaten Asal
    $topKota = DB::table('psb_peserta_online')
      ->join('kota_kab_tbl', function ($join) {
        $join->on('psb_peserta_online.kota_id', '=', 'kota_kab_tbl.id_kota_kab')
             ->on('psb_peserta_online.prov_id', '=', 'kota_kab_tbl.id_provinsi');
      })
      ->whereNull('psb_peserta_online.deleted_at')
      ->when($selectedGelombang !== 'all', function ($q) use ($selectedGelombang) {
        $q->where('psb_peserta_online.gelombang_id', $selectedGelombang);
      })
      ->select('kota_kab_tbl.nama_kota_kab as nama', DB::raw('COUNT(*) as total'))
      ->groupBy('kota_kab_tbl.id_provinsi', 'kota_kab_tbl.id_kota_kab', 'kota_kab_tbl.nama_kota_kab')
      ->orderBy('total', 'desc')
      ->limit(10)
      ->get();

    // 8. Top 10 Provinsi Asal
    $topProvinsi = DB::table('psb_peserta_online')
      ->join('provinsi_tbl', 'psb_peserta_online.prov_id', '=', 'provinsi_tbl.id_provinsi')
      ->whereNull('psb_peserta_online.deleted_at')
      ->when($selectedGelombang !== 'all', function ($q) use ($selectedGelombang) {
        $q->where('psb_peserta_online.gelombang_id', $selectedGelombang);
      })
      ->select('provinsi_tbl.nama_provinsi as nama', DB::raw('COUNT(*) as total'))
      ->groupBy('provinsi_tbl.nama_provinsi')
      ->orderBy('total', 'desc')
      ->limit(10)
      ->get();

    // 9. Asal Jenjang Sekolah
    $jenjangRaw = DB::table('psb_peserta_online')
      ->join('psb_sekolah_asal', 'psb_peserta_online.id', '=', 'psb_sekolah_asal.psb_peserta_id')
      ->whereNull('psb_peserta_online.deleted_at')
      ->whereNull('psb_sekolah_asal.deleted_at')
      ->when($selectedGelombang !== 'all', function ($q) use ($selectedGelombang) {
        $q->where('psb_peserta_online.gelombang_id', $selectedGelombang);
      })
      ->select('psb_sekolah_asal.jenjang', DB::raw('COUNT(*) as total'))
      ->groupBy('psb_sekolah_asal.jenjang')
      ->get();

    $jenjangMap = [1 => 'TK', 2 => 'RA', 3 => 'SD / MI'];
    $jenjangCounts = ['TK' => 0, 'RA' => 0, 'SD / MI' => 0, 'Lainnya / Kosong' => 0];
    foreach ($jenjangRaw as $row) {
      $label = $jenjangMap[(int) $row->jenjang] ?? 'Lainnya / Kosong';
      $jenjangCounts[$label] += (int) $row->total;
    }

    // 10. Sebaran Usia Calon Santri (Tahun)
    $lahirList = $baseQuery()->whereNotNull('tanggal_lahir')->where('tanggal_lahir', '>', 0)->pluck('tanggal_lahir');
    $usiaBuckets = [
      '≤ 5 Thn' => 0,
      '6 Thn' => 0,
      '7 Thn' => 0,
      '8 Thn' => 0,
      '9 Thn' => 0,
      '≥ 10 Thn' => 0,
    ];
    $today = new DateTime('today');
    foreach ($lahirList as $ts) {
      $dob = new DateTime(date('Y-m-d', (int) $ts));
      $age = $dob->diff($today)->y;
      if ($age <= 5) {
        $usiaBuckets['≤ 5 Thn']++;
      } elseif ($age == 6) {
        $usiaBuckets['6 Thn']++;
      } elseif ($age == 7) {
        $usiaBuckets['7 Thn']++;
      } elseif ($age == 8) {
        $usiaBuckets['8 Thn']++;
      } elseif ($age == 9) {
        $usiaBuckets['9 Thn']++;
      } else {
        $usiaBuckets['≥ 10 Thn']++;
      }
    }

    return view('admin.psb.statistik', compact(
      'title',
      'gelombangList',
      'selectedGelombang',
      'totalPendaftar',
      'lakiLaki',
      'perempuan',
      'sudahValidasi',
      'menungguValidasi',
      'belumBayar',
      'berkasLengkap',
      'berkasSebagian',
      'belumBerkas',
      'saudaraAktif',
      'saudaraAlumni',
      'saudaraTidakAda',
      'tanggalLabels',
      'tanggalCounts',
      'sumberCounts',
      'sumberLainnyaList',
      'topKota',
      'topProvinsi',
      'jenjangCounts',
      'usiaBuckets'
    ));
  }

  public function simpan_template_pesan(Request $request)
  {
    $request->validate([
      'id' => 'required|integer',
      'template_pesan' => 'required|string',
    ]);

    $get_pesan = TemplatePesan::findOrFail($request->id);
    $get_pesan->pesan = $request->template_pesan;
    $get_pesan->save();

    if ($request->ajax()) {
      return response()->json([
        'status' => 'success',
        'message' => 'Template pesan berhasil disimpan.',
      ]);
    }

    return redirect()->back()->with('success', 'Template pesan WA berhasil disimpan.');
  }
  public function edit_ujian($id)
  {
    $peserta = PsbPesertaOnline::where('id', $id)->first();
    $walisan = PsbWaliPesertum::where('psb_peserta_id', $id)->first();
    $user = UserPsb::where('no_pendaftaran', $peserta->no_pendaftaran)->first();
    $template_pesan = TemplatePesan::where('status', 1)->first();

    $pesan = str_replace('{{nama}}', $peserta->nama, $template_pesan->pesan);
    $pesan = str_replace('{{tanggal_validasi}}', date('Y-m-d H:i:s', $peserta->tanggal_validasi), $pesan);
    $pesan = str_replace('{{no_test}}', $peserta->no_test, $pesan);
    $pesan = str_replace('{{username}}', $user->username, $pesan);
    $pesan = str_replace('{{password}}', $user->password_ori, $pesan);

    $data['pesan'] = $pesan;
    $data['nama'] = $peserta->nama;
    $data['no_hp'] = $walisan->no_hp;
    return $data;
  }
  public function kirim_wa(Request $request)
  {
    $no_hp = $request->no_hp;
    $pesan = $request->pesan;
    $data['no_wa'] = $request->no_hp;
    $data['pesan'] = $pesan;

    Helpers_wa::send_wa($data);
  }
  public function kirim_file_pengumuman($id)
  {
    $peserta = PsbPesertaOnline::where('id', $id)->first();
    $walisan = PsbWaliPesertum::where('psb_peserta_id', $id)->first();

    $data['no_wa'] = $walisan->no_hp;
    $data['file'] = 'https://manajemen.ppatq-rf.id/assets/file/pengumuman-2027.pdf';

    if (Helpers_wa::send_wa_file($data)) {  
      $update_peserta = PsbPesertaOnline::find($id);
      $update_peserta->pengumuman_validasi_wa = 1;
      $update_peserta->save();
    } else {
      echo 'gagal Kirim File';
    }
  }
  public function kirim_file_warning($id)
  {
    $peserta = PsbPesertaOnline::where('id', $id)->first();
    $walisan = PsbWaliPesertum::where('psb_peserta_id', $id)->first();
    $user = UserPsb::where('no_pendaftaran', $peserta->no_pendaftaran)->first();
    $pesan = "*Otomatis dari Sistem Manajamen PSB PPATQ.*

Mohon maaf,
pada catatan Panitia Penerimaan Santri Baru PPATQ-RF, belum ada bukti bayar/transfer *biaya pendaftaran*

Untuk itu segera melakukan pembayaran atau jika sudah melakukan pembayaran *biaya pendaftaran*, mohon segera dilaporan melalui alamat psb.ppatq-rf.id dengan

    username : {{username}}
    password : {{password}}

    atau

kirim bukti bayar ke nomor
0822 9857 6026 (ust. Aris).

Karena akan digunakan rujukan dikirimnya syarat-syarat mengikuti test seleksi.

Kami sampaikan permohonan maaf, jika ada WA ini karena mengganggu dan abaikan apabila sudah melakukan pembayaran.

Silakan dipastikan telah mendapatkan syarat & informasi untuk mengikuti test seleksi santri baru PPATQ-RF.

Terimakasih.";
    $pesan = str_replace('{{username}}', $user->username, $pesan);
    $pesan = str_replace('{{password}}', $user->password_ori, $pesan);
    $data['no_wa'] = $walisan->no_hp;
    $data['pesan'] = $pesan;

    if (Helpers_wa::send_wa($data)) {
      $update_peserta = PsbPesertaOnline::find($id);
      $update_peserta->warning_pembayaran_wa = 1;
      $update_peserta->save();
      echo 'Berhasil';
    } else {
      echo 'gagal Kirim File';
    }
  }
  public function exportData()
  {
    return Excel::download(new PsbExport(), 'DataPSB.xlsx');
  }
  public function no_wa(String $id){
    $peserta[] = PsbPesertaOnline::where('id',$id)->first();
    $peserta[] = PsbWaliPesertum::where('psb_peserta_id', $id)->first();
    $user = UserPsb::where('no_pendaftaran',$peserta[0]->no_pendaftaran)->first();

    $template = TemplatePesan::where('status', 2)->first();
    $pesanTemplate = $template && !empty($template->pesan)
      ? $template->pesan
      : $this->getDefaultWaPsbTemplate();

    $pesan = str_replace(
      ['{{nama}}', '{{no_pendaftaran}}', '{{username}}', '{{password}}'],
      [
        $peserta[0]->nama ?? '',
        $peserta[0]->no_pendaftaran ?? '',
        $user->username ?? '',
        $user->password_ori ?? '',
      ],
      $pesanTemplate
    );

    $peserta['pesan'] = $pesan;
    return $peserta;
  }
  public function resend_wa(Request $request){
    $data['no_wa'] = $request->no_telp;
    $data['pesan'] = $request->pesan;

    if (Helpers_wa::send_wa($data)) {
      return redirect()->back();
      //echo 'Berhasil';

    } else {
      return redirect()->back();
    }
  }
}
