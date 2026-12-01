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
        var_dump($request->data['pasien']); die;
        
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

        $nameFile = "tmp_$request->berkas" . $request->id_berkas . $request->visit_id . ".docx";
        // $outputPath = storage_path('app/public/'.$nameFile);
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
    }

    private function xmlSafe($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
