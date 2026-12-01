<?php

namespace App\Http\Controllers\Api;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\TemplateProcessor;

class Word_builderController
{
    public function generate_word($request)
    {
        try {
            if ($request->berkas == 'resume_medis') {
                $fileWord = $this->set_resume_medis($request);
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

    private function set_resume_medis_ri($request)
    {

        $templatePath = storage_path('app/template/resume_medis_ri.docx');
        if (!file_exists($templatePath)) {
            throw new \Exception("Template DOCX tidak ditemukan: {$templatePath}", 205);
        }

        $tempTemplate = $this->prepareTemplate($templatePath);

        try {
            $template = new TemplateProcessor($tempTemplate);

            $data = $request->data;
            $pasien = $data['pasien'] ?? [];
            throw new \Exception("datapx: {$pasien}", 205); die();
            // 1. Data Pasien Header
            $template->setValue('nama_pasien', $this->xmlSafe($pasien['namapasien'] ?? '-'));
            $template->setValue('rm', $this->xmlSafe($pasien['norm'] ?? '-'));
            $template->setValue('tgl_lahir', $this->xmlSafe($pasien['tgllahir'] ?? '-'));
            $template->setValue('nik', $this->xmlSafe($pasien['nik'] ?? '-'));
            $template->setValue('alamat', $this->xmlSafe($pasien['alamat'] ?? '-'));

            $template->setValue('datein', $this->xmlSafe($pasien['datein'] ?? '-'));
            $template->setValue('dateout', $this->xmlSafe($pasien['dateout'] ?? '-'));
            $template->setValue('keluhanutama', $this->xmlSafe($pasien['keluhanutama'] ?? '-'));
            $template->setValue('pemeriksaanfisik', $this->xmlSafe($pasien['pemeriksaanfisik'] ?? '-'));
            $template->setValue('diagnosa', $this->xmlSafe($pasien['diagnosa'] ?? '-'));
            $template->setValue('tindakan', $this->xmlSafe($pasien['tindakan'] ?? '-'));
            $template->setValue('terapi', $this->xmlSafe($pasien['terapi'] ?? '-'));
            
            $template->setValue('dirumah', $this->xmlSafe($pasien['dirumah'] ?? '-'));
            $template->setValue('drkonsulan', $this->xmlSafe($pasien['drkonsulan'] ?? '-'));
            $template->setValue('alergi', $this->xmlSafe($pasien['alergi'] ?? '-'));
            $template->setValue('laboratorium', $this->xmlSafe($pasien['laboratorium'] ?? '-'));
            $template->setValue('radiologi', $this->xmlSafe($pasien['radiologi'] ?? '-'));
            $template->setValue('tindaklanjut', $this->xmlSafe($pasien['tindaklanjut'] ?? '-'));
            $template->setValue('kondisi', $this->xmlSafe($pasien['kondisi'] ?? '-'));
            $template->setValue('edukasi', $this->xmlSafe($pasien['edukasi'] ?? '-'));
            $template->setValue('dokumen', $this->xmlSafe($pasien['dokumen'] ?? '-'));



            // 5. Tanggal & DPJP
            $tanggal = !empty($data['dateout']) ? $data['dateout'] : Carbon::now()->translatedFormat('d F Y');
            $template->setValue('tanggal', $this->xmlSafe($tanggal));

            $template->setValue('nama_dokter', $this->xmlSafe($pasien['namadokter'] ?? '-'));

            // Lokasi output DOCX
            $nameFile = "tmp_$request->berkas" . $request->id_berkas . $request->visit_id . ".docx";
            $outputDir = '/mnt/docxfile';
            // $outputDir = storage_path('app/public/' . $nameFile);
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
        } finally {
            if (file_exists($tempTemplate)) {
                @unlink($tempTemplate);
            }
        }
    }

    /*private function set_resume_medis_ri($request)
    {
        $templatePath = storage_path('app/template/resume_medis_ri.docx');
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
    }*/

    private function xmlSafe($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
