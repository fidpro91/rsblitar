<?php

namespace App\Http\Controllers\Api;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\TemplateProcessor;

class Word_builderController
{
    public function generate_word($request)
    {
        
        try {
            if ($request->berkas == 'resume_medis') {
                $fileWord = $this->set_resume_medis($request);
            } elseif ($request->berkas == 'resep') {
                $fileWord = $this->set_resep($request);
            } elseif ($request->berkas == 'pemeriksaan_fisik') {
                $fileWord = $this->set_pemeriksaan_fisik($request);
            } elseif ($request->berkas == 'resume_medis_ri') {
                $fileWord = $this->set_resume_medis_ri($request);
            } else {
                throw new \Exception("Template DOCX belum di setting", 201);
            }
            return $fileWord;
        } catch (\Exception $e) {
            return [
                'code'      => ($e->getCode() == 0 ? 501 : $e->getCode()),
                'message'   => $e->getMessage() . ' line ' . $e->getLine() . ' File ' . $e->getFile(),
            ];
        }
    }

    private function set_resume_medis($request)
    {
        //$this->validasi_resumeMedis($request);

        $templatePath = storage_path('app/template/resume_medis.docx');
        if (!file_exists($templatePath)) {
            throw new \Exception("Template DOCX tidak ditemukan: {$templatePath}", 205);
        }
        $template = new TemplateProcessor($templatePath);
        // dataPasien
        $dataPasien = collect($request->data['pasien']);
        // Isi placeholder dengan value dummy
        foreach ($dataPasien as $key => $value) {
            $template->setValue($key, $value);
        }

        /*$dataDiagnosa = [];
        $dataDiagnosa = collect($request->data['diagnosa'])
            ->map(function ($d, $i) {
                return [
                    "diag.no"         => $i + 1,
                    "diag.nama"       => $d['diagnosa_name'],
                    //"diag.kode_im"    => $d['kode_im'] ?? Null,
                    //"diag.kode_icd10" => $d['icd10'] ?? Null,
                    "diag.kasus"      => $d['kasus'],
                    "diag.poli"       => $d['poli_name'],
                    "diag.dokter"     => $d['dokter'],
                ];
            })
            ->toArray();
        $template->cloneRowAndSetValues('diag.no', $dataDiagnosa);*/

        /*$dataTindakan = [];
        if ($request->data['tindakan']) {
            $dataTindakan = collect($request->data['tindakan'])
                ->map(function ($d, $i) {
                    return [
                        "tind.no"               => $i + 1,
                        "tind.nama"             => $d['nama'],
                        //"tind.kode_im"          => $d['kode_im'] ?? Null,
                        //"tind.kode_icd9"        => $d['kode_icd9'] ?? Null,
                        "tind.dokter"           => $d['dokter'],
                    ];
                })
                ->toArray();
            $template->cloneRowAndSetValues('tind.no', $dataTindakan);
        } else {
            $template->setValue('tind.no', '');
            $template->setValue('tind.nama', '');
            //$template->setValue('tind.kode_im', '');
            //$template->setValue('tind.kode_icd9', '');
            $template->setValue('tind.dokter', '');
        }*/

        /*if (is_array($request->data['pemeriksaan'])) {
            $dataPemeriksaan = collect($request->data['pemeriksaan'])
                ->map(fn($v) => "- " . $v)
                ->implode("\n");
        } else {
            $dataPemeriksaan = $request->data['pemeriksaan'];
        }
        $template->setValue('pemeriksaan', $dataPemeriksaan);

        if (is_array($request->data['terapi'])) {
            $dataTerapi = collect($request->data['terapi'])->implode(", ");
        } else {
            $dataTerapi = $request->data['terapi'];
        }
        $template->setValue('terapi', $dataTerapi);*/

        $template->setValue("nama_dokter", $request->namadokter);
        $template->setValue("tanggal", Carbon::now()->translatedFormat('d F Y'));
        // Lokasi output DOCX
        $nameFile = "tmp_$request->berkas" . $request->id_berkas . $request->visit_id . ".docx";
        // $outputPath = storage_path('app/public/'.$nameFile);
        $outputPath = "/mnt/docxfile/$nameFile";
        $template->saveAs($outputPath);

        return [
            "code"      => 200,
            "message"   => "OK",
            "file"      => $nameFile,
            "location"  => $outputPath
        ];
    }

    private function set_pemeriksaan_fisik($request)
    {
        // $this->validasi_resumeMedis($request);
        $templatePath = storage_path('app/template/pemeriksaan_fisik.docx');
        if (!file_exists($templatePath)) {
            throw new \Exception("Template DOCX tidak ditemukan: {$templatePath}", 205);
        }
        $template = new TemplateProcessor($templatePath);
        // dataPasien
        $dataPasien = collect($request->data['pasien']);
        foreach ($dataPasien as $key => $value) {
            $template->setValue($key, $value);
        }

        // pemeriksaan fisik
        $dataPemeriksaan = collect($request->data['pemeriksaan_fisik'])->map(fn($v) => $this->xmlSafe($v))->toArray();
        foreach ($dataPemeriksaan as $key => $value) {
            $template->setValue($key, $value);
        }

        // kondisi keluar
        $kondisiKeluar = collect($request->data['kondisiKeluar'])->map(fn($v) => $this->xmlSafe($v))->toArray();
        foreach ($kondisiKeluar as $key => $value) {
            $template->setValue($key, $value);
        }

        //gambar fisik
        $gambarPemeriksaan = $request->data['gambarPemeriksaan']['image'];
        if (!str_starts_with($gambarPemeriksaan, 'data:image')) {
            throw new \Exception("Format gambar tidak valid", 205);
        }
        $imageData = base64_decode(
            preg_replace('#^data:image/\w+;base64,#i', '', $gambarPemeriksaan)
        );
        $tempPath = storage_path('app/temp/gambar.png');
        file_put_contents($tempPath, $imageData);
        // $tempPath = public_path('anatomi.png');
        $template->setImageValue('gambarPemeriksaan', [
            'path'      => $tempPath,
            'width'     => (!empty($request->data['gambarPemeriksaan']['width']) ? $request->data['gambarPemeriksaan']['width'] : 1000),
            'height'    => (!empty($request->data['gambarPemeriksaan']['height']) ? $request->data['gambarPemeriksaan']['height'] : 500),
            'ratio' => true
        ]);

        $dataDiagnosa = [];
        $dataDiagnosa = collect($request->data['diagnosa'])
            ->map(function ($d) {
                return [
                    "diag.prioritas"        => $d['prioritas'],
                    "diag.diagnosaKerja"    => $d['diagnosa_kerja'],
                    "diag.diagnosaBanding"  => $d['diagnosa_banding'],
                ];
            })
            ->toArray();
        $template->cloneRowAndSetValues('diag.prioritas', $dataDiagnosa);

        $template->setValue("nama_dokter", $request->namaDokter);
        $template->setValue("tanggal", Carbon::now()->translatedFormat('d F Y'));
        // Lokasi output DOCX
        $nameFile = "tmp_$request->berkas" . $request->id_berkas . $request->visit_id . time() . ".docx";
        // $outputPath = storage_path('app/public/'.$nameFile);
        $outputPath = "/mnt/docxfile/$nameFile";
        $template->saveAs($outputPath);

        return [
            "code"      => 200,
            "message"   => "OK",
            "file"      => $nameFile,
            "location"  => $outputPath
        ];
    }

    private function set_resep($request)
    {
        $this->validasi_resep($request);

        $templatePath = storage_path('app/template/resep.docx');
        if (!file_exists($templatePath)) {
            throw new \Exception("Template DOCX tidak ditemukan: {$templatePath}", 205);
        }
        $template = new TemplateProcessor($templatePath);
        // dataPasien
        $dataPasien = collect($request->data['pasien']);
        // Isi placeholder dengan value dummy
        foreach ($dataPasien as $key => $value) {
            $template->setValue($key, $value);
        }

        // data resep
        $dataResep = collect($request->data['resep']);
        // Isi placeholder dengan value dummy
        foreach ($dataResep as $key => $value) {
            $template->setValue($key, $value);
        }

        if (is_array($request->data['listObat'])) {
            $dataObat = collect($request->data['listObat'])
                ->implode("\n");
            $template->setValue('listObat', $dataObat);
        } else {
            $template->setValue('listObat', $request->data['listObat']);
        }

        if (is_array($request->data['listRacikan'])) {
            $dataRacikan = collect($request->data['listRacikan'])->implode("\n");
            $template->setValue('obatRacikan', $dataRacikan);
        } else {
            $template->setValue('obatRacikan', $request->data['listRacikan']);
        }

        $template->setValue("namaDokter", $request->namaDokter);
        $template->setValue("tanggal", Carbon::now()->translatedFormat('d F Y'));
        // Lokasi output DOCX
        $nameFile = "tmp_$request->berkas" . $request->id_berkas . $request->visit_id . ".docx";
        // $outputPath = storage_path('app/public/'.$nameFile);
        $outputPath = "/mnt/docxfile/$nameFile";
        $template->saveAs($outputPath);

        return [
            "code"      => 200,
            "message"   => "OK",
            "file"      => $nameFile,
            "location"  => $outputPath
        ];
    }

    private function validasi_resumeMedis($request)
    {
        try {
            $request->validate([
                // Validasi pasien
                'data.pasien'                       => 'required|array',
                'data.pasien.rm'                    => 'required|string',
                'data.pasien.sep'                   => 'nullable',
                'data.pasien.nama_pasien'           => 'required|string',
                'data.pasien.nik'                   => 'required|string',
                'data.pasien.total_biaya'           => 'required|string',
                'data.pasien.jenis_perawatan'       => 'required|string',
                'data.pasien.tgl_masuk'             => 'required|date',
                'data.pasien.tgl_keluar'            => 'required|date',
                'data.pasien.jumlah_hari'           => 'required|string',
                'data.pasien.tgl_lahir'             => 'required|date',
                'data.pasien.usia'                  => 'nullable',
                'data.pasien.usia_detail'           => 'nullable',
                'data.pasien.berat_lahir'           => 'nullable',
                'data.pasien.jenis_kelamin'         => 'required|string',
                'data.pasien.anamnesa'              => 'nullable',
                'data.pasien.cara_pulang'           => 'required|string',

                // diagnosa
                'data.diagnosa'                     => 'required|array|min:1',
                'data.diagnosa.*.diagnosa_name'     => 'required|string',
                //'data.diagnosa.*.kode_im'           => 'required|string',
                //'data.diagnosa.*.icd10'             => 'required|string',
                'data.diagnosa.*.kasus'             => 'required|string',
                'data.diagnosa.*.poli_name'         => 'required|string',
                'data.diagnosa.*.dokter'            => 'required|string',

                'data.pemeriksaan'                  => 'nullable',
                'data.terapi'                       => 'nullable',
            ]);
        } catch (ValidationException $e) {
            $errorMessage = $e->validator->errors()->first();
            throw new \Exception("Validasi gagal: " . $errorMessage, 206);
        }
    }

    private function validasi_resep($request)
    {
        try {
            $request->validate([
                'data.pasien'                       => 'required|array',
                'data.pasien.norm'                  => 'required|string',
                'data.pasien.namaPasien'            => 'required|string',
                'data.pasien.nikPasien'             => 'required|string',
                'data.pasien.tanggalLahir'          => 'required|date',
                'data.pasien.alamatPasien'          => 'nullable',
                'data.pasien.beratBadan'            => 'nullable',

                'data.resep'                        => 'required|array',
                'data.resep.dokterPelayanan'        => 'required|string',
                'data.resep.tanggalResep'           => 'required|date',
                'data.resep.ruang'                  => 'required|string',
                'data.resep.riwayatAlergi'          => 'required|string',
                'data.resep.noResep'                => 'required|string',

                'data.pemeriksaan'                  => 'nullable',
                'data.terapi'                       => 'nullable',
            ]);
        } catch (ValidationException $e) {
            $errorMessage = $e->validator->errors()->first();
            throw new \Exception("Validasi gagal: " . $errorMessage, 206);
        }
    }

    private function set_resume_medis_ri($request)
    {
        $data = $this->validasi_resumeMedisRI($request);

        $templatePath = storage_path('app/template/resume_medis_ri.docx');
        if (!file_exists($templatePath)) {
            throw new \Exception("Template DOCX tidak ditemukan: {$templatePath}", 205);
        }

        $template = new TemplateProcessor($templatePath);

        // 1. Data Pasien Header
        $template->setValue('rm', $this->xmlSafe($data['rm'] ?? '-'));
        $template->setValue('nama_pasien', $this->xmlSafe($data['nama_pasien'] ?? '-'));
        $template->setValue('tgl_lahir', $this->xmlSafe($data['tgl_lahir'] ?? '-'));
        $template->setValue('nik', $this->xmlSafe($data['nik'] ?? '-'));
        $template->setValue('alamat', $this->xmlSafe($data['alamat'] ?? '-'));

        // 2. Waktu Rawat & Lama Dirawat (template memiliki akhiran "Hari" setelah ${lama})
        $dateIn = $data['datein'] ?? $data['tglmasuk'] ?? $data['tgl_masuk'] ?? '-';
        $dateOut = $data['dateout'] ?? $data['tglkeluar'] ?? $data['tgl_keluar'] ?? '-';
        $lamaRaw = trim((string) ($data['lama'] ?? $data['jumlah_hari'] ?? '-'));
        $lama = trim(preg_replace('/\s*hari\s*$/i', '', $lamaRaw));

        $template->setValue('datein', $this->xmlSafe($dateIn ?: '-'));
        $template->setValue('dateout', $this->xmlSafe($dateOut ?: '-'));
        $template->setValue('lama', $this->xmlSafe($lama !== '' ? $lama : '-'));

        // 3. Anamnesa & Pemeriksaan Fisik
        $keluhanUtama = $this->formatRiField($data['keluhanutama'] ?? $data['keluhan_utama'] ?? $data['indikasi'] ?? $data['indikasi_dirawat'] ?? null);
        $pemeriksaanFisik = $this->formatRiField($data['pemeriksaanfisik'] ?? $data['pemeriksaan_fisik'] ?? null);

        $template->setValue('keluhanutama', $this->xmlSafe($keluhanUtama));
        $template->setValue('pemeriksaanfisik', $this->xmlSafe($pemeriksaanFisik));

        // 4. Diagnosa & Tindakan
        $diagnosa = $this->formatRiList($data['diagnosa'] ?? null, ['diagnosa_name', 'nama'], ['icd10', 'kode_icd10']);
        $tindakan = $this->formatRiList($data['tindakan'] ?? null, ['nama', 'tindakan_name'], ['kode_icd9', 'icd9']);

        $template->setValue('diagnosa', $this->xmlSafe($diagnosa));
        $template->setValue('tindakan', $this->xmlSafe($tindakan));

        // 5. Terapi Selama Dirawat & Terapi Saat Dirumah
        $terapi = $this->formatRiField($data['terapi'] ?? null);
        $dirumah = $this->formatRiField($data['dirumah'] ?? $data['terapi_dirumah'] ?? $data['obat_pulang'] ?? null);

        $template->setValue('terapi', $this->xmlSafe($terapi));
        $template->setValue('dirumah', $this->xmlSafe($dirumah));

        // 6. Konsultasi Dokter, Alergi, Laboratorium, Radiologi
        $drKonsulan = $this->formatRiField($data['drkonsulan'] ?? $data['konsultasi'] ?? null);
        $alergi = $this->formatRiField($data['alergi'] ?? null, ', ');
        $laboratorium = $this->formatRiField($data['laboratorium'] ?? $data['hasillab'] ?? $data['hasil_lab'] ?? null);
        $radiologi = $this->formatRiField($data['radiologi'] ?? $data['hasilrad'] ?? $data['hasil_rad'] ?? $data['hasil_radiologi'] ?? null);

        $template->setValue('drkonsulan', $this->xmlSafe($drKonsulan));
        $template->setValue('alergi', $this->xmlSafe($alergi));
        $template->setValue('laboratorium', $this->xmlSafe($laboratorium));
        $template->setValue('radiologi', $this->xmlSafe($radiologi));

        // 7. Kondisi Waktu Keluar, Tindak Lanjut, Edukasi, Dokumen Disertakan
        $tindakLanjut = $this->formatRiField($data['tindaklanjut'] ?? $data['tindak_lanjut'] ?? null);
        $kondisiRaw = $data['kondisi'] ?? $data['kondisi_keluar'] ?? $data['carakeluar'] ?? $data['cara_keluar'] ?? null;
        $kondisi = ($kondisiRaw !== null && trim((string) $kondisiRaw) !== '') ? trim((string) $kondisiRaw) : '';
        $edukasi = $this->formatRiField($data['edukasi'] ?? null);
        $dokumen = $this->formatRiField($data['dokumen'] ?? null);

        $template->setValue('tindaklanjut', $this->xmlSafe($tindakLanjut));
        $template->setValue('kondisi', $this->xmlSafe($kondisi));
        $template->setValue('edukasi', $this->xmlSafe($edukasi));
        $template->setValue('dokumen', $this->xmlSafe($dokumen));

        // 8. Tanggal, QR TTE, DPJP & NIP
        $tanggal = !empty($data['tanggal']) ? $data['tanggal'] : Carbon::now()->translatedFormat('d F Y');
        $dpjpName = $data['nama_dokter'] ?? $data['dpjp_name'] ?? $data['dokter'] ?? $request->nama ?? $request->nama_dokter ?? '-';
        $dpjpNik = $data['dpjpnik'] ?? $data['dpjpnip'] ?? $data['nip'] ?? $request->dpjpnik ?? $request->dpjpnip ?? '-';

        $template->setValue('tanggal', $this->xmlSafe($tanggal));
        // Template memakai ${QR}; ubah ke {QR} agar terbaca oleh engine TTE BSrE
        $template->setValue('QR', '{QR}');
        $template->setValue('nama_dokter', $this->xmlSafe($dpjpName ?: '-'));
        $template->setValue('dpjpnik', $this->xmlSafe($dpjpNik ?: '-'));

        // Lokasi output DOCX
        $nameFile = "tmp_$request->berkas" . $request->id_berkas . $request->visit_id . ".docx";
        $outputDir = '/mnt/docxfile';
        if (!file_exists($outputDir)) {
            @mkdir($outputDir, 0777, true);
        }
        $outputPath = "$outputDir/$nameFile";
        $template->saveAs($outputPath);

        return [
            "code"      => 200,
            "message"   => "OK",
            "file"      => $nameFile,
            "location"  => $outputPath
        ];
    }

    /**
     * Ekstrak payload resume medis rawat inap dari data terbungkus (data.*),
     * JSON string, root payload, maupun struktur lama (data.pasien).
     */
    private function extractResumeMedisRiData($request): array
    {
        $data = $request->input('data');
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $data = $decoded;
            }
        }

        if (!is_array($data) || empty($data)) {
            $data = $request->all();
        }

        if (isset($data['pasien']) && is_array($data['pasien'])) {
            $data = array_merge($data['pasien'], $data);
        }

        return $data;
    }

    private function formatRiField($value, string $separator = "\n"): string
    {
        if (is_array($value)) {
            $filtered = collect($value)
                ->map(fn($item) => is_scalar($item) ? trim((string) $item) : json_encode($item))
                ->filter(fn($item) => $item !== '');

            return $filtered->isNotEmpty() ? $filtered->implode($separator) : '-';
        }

        $text = trim((string) ($value ?? ''));
        return $text !== '' ? $text : '-';
    }

    private function formatRiList($value, array $nameKeys, array $codeKeys): string
    {
        if (is_array($value)) {
            if (empty($value)) {
                return '-';
            }

            return collect($value)->values()->map(function ($item, $i) use ($nameKeys, $codeKeys) {
                if (is_array($item)) {
                    $nama = '';
                    foreach ($nameKeys as $k) {
                        if (!empty($item[$k])) {
                            $nama = $item[$k];
                            break;
                        }
                    }
                    $code = '';
                    foreach ($codeKeys as $k) {
                        if (!empty($item[$k])) {
                            $code = $item[$k];
                            break;
                        }
                    }
                    return ($i + 1) . ". " . $nama . ($code !== '' ? " ({$code})" : "");
                }

                return ($i + 1) . ". " . $item;
            })->implode("\n");
        }

        $text = trim((string) ($value ?? ''));
        return $text !== '' ? $text : '-';
    }

    private function validasi_resumeMedisRI($request): array
    {
        $data = $this->extractResumeMedisRiData($request);

        $validator = Validator::make($data, [
            'rm'                => 'required|string',
            'nama_pasien'       => 'required|string',
            'tgl_lahir'         => 'required|string',
            'nik'               => 'required|string',
            'alamat'            => 'nullable|string',
            'datein'            => 'nullable|string',
            'dateout'           => 'nullable|string',
            'lama'              => 'nullable',
            'pemeriksaanfisik'  => 'nullable',
            'keluhanutama'      => 'nullable|string',
            'diagnosa'          => 'nullable',
            'tindakan'          => 'nullable',
            'terapi'            => 'nullable',
            'dirumah'           => 'nullable',
            'konsultasi'        => 'nullable',
            'drkonsulan'        => 'nullable',
            'alergi'            => 'nullable',
            'laboratorium'      => 'nullable',
            'radiologi'         => 'nullable',
            'tindaklanjut'      => 'nullable|string',
            'kondisi'           => 'nullable|string',
            'edukasi'           => 'nullable|string',
            'dokumen'           => 'nullable|string',
            'tanggal'           => 'nullable|string',
            'dpjpnip'           => 'nullable|string',
            'dpjpnik'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new \Exception("Validasi gagal: " . $validator->errors()->first(), 206);
        }

        return $data;
    }

    private function xmlSafe($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
