<?php

namespace App\Libraries;

use App\Models\Mlm\MlmOperations;
use DomainException;

class MlmReportPdf
{
    public function generate(string $title, array $company, string $watermark, array $headings, iterable $records): string
    {
        $rows = [];
        foreach ($records as $row) {
            if (count($rows) >= 2000) {
                throw new DomainException('This PDF exceeds the 2,000-record limit. Apply narrower filters or download CSV.');
            }
            $rows[] = array_values($row);
        }
        return $this->render('mlm_report.py', [
            'title' => $title, 'company' => $company['brand_name'] ?: $company['name'],
            'logo' => base64_encode($company['logo'] ?? ''), 'watermark' => $watermark,
            'headings' => $headings, 'rows' => $rows,
        ]);
    }

    public function certificate(array $record, array $company, string $reference, array $design = [], bool $preview = false, string $verificationUrl = ''): string
    {
        $defaults = json_decode($company['certificate_images'] ?? '{}', true) ?? [];
        $artworkLayout = json_decode($company['certificate_artwork_layout'] ?? '{}', true) ?? [];
        foreach (['iso_badge' => 'iso-9001-sample.jpg', 'achievement_logo' => 'achievement-medal.jpg'] as $key => $filename) {
            if (empty($defaults[$key])) {
                $assetPath = ROOTPATH . 'public/assets/certificates/samples/' . $filename;
                if (is_file($assetPath)) {
                    $defaults[$key] = base64_encode((string) file_get_contents($assetPath));
                }
            }
        }
        $theme = $design['theme'] ?? ($company['certificate_default_theme'] ?? 'classic');
        $customThemes = json_decode($company['certificate_custom_themes'] ?? '{}', true) ?: [];
        $customBackground = $customThemes[$theme]['image'] ?? '';
        return $this->render('lms_certificate.py', [
            'company' => ($design['issuer'] ?? '') ?: (($company['certificate_issuer'] ?? '') ?: ($company['brand_name'] ?: $company['name'])),
            'certificate_type' => $design['certificate_type'] ?? 'completion',
            'logo' => isset($design['logo']) ? base64_encode($design['logo']) : ($defaults['logo'] ?? base64_encode($company['logo'] ?? '')),
            'logo_position' => $design['logo_position'] ?? 'center',
            'artwork_layout' => $artworkLayout,
            'background' => $customBackground !== '' ? $customBackground : base64_encode($design['background'] ?? ''),
            'seals' => json_decode($design['seals'] ?? 'null', true)
                ?: (empty($design['stamp']) ? (isset($defaults['seal']) ? [$defaults['seal']] : []) : [base64_encode($design['stamp'])]),
            'stamps' => json_decode($design['stamps'] ?? 'null', true) ?: (isset($defaults['stamp']) ? [$defaults['stamp']] : []),
            'student_photo' => ! empty($design['show_student_photo']) ? base64_encode($design['student_photo'] ?? '') : '',
            'theme' => $theme,
            'theme_artwork' => '',
            'stamp_side' => $design['stamp_side'] ?? 'right',
            'student' => $record['title'],
            'course' => $record['field_course'],
            'admission' => $record['field_admission_number'],
            'father_name' => $record['father_name'] ?? '',
            'assessment_grade' => $design['assessment_grade'] ?? '',
            'registration_line' => ($design['registration_line'] ?? '') ?: ($company['certificate_registration_line'] ?? ''),
            'school_number' => $company['certificate_school_number'] ?? '',
            'grade_scale' => $design['grade_scale'] ?? '',
            'msme_logo' => isset($design['msme_logo']) ? base64_encode($design['msme_logo']) : ($defaults['msme_logo'] ?? ''),
            'iso_badge' => isset($design['iso_badge']) ? base64_encode($design['iso_badge']) : ($defaults['iso_badge'] ?? ''),
            'school_stamp' => isset($design['school_stamp']) ? base64_encode($design['school_stamp']) : ($defaults['school_stamp'] ?? ''),
            'achievement_logo' => isset($design['achievement_logo']) ? base64_encode($design['achievement_logo']) : ($defaults['achievement_logo'] ?? ''),
            'start' => MlmOperations::orderDate($record['field_joining_date']),
            'end' => MlmOperations::orderDate($record['field_end_date']),
            'duration' => (int) $record['field_duration_months'],
            'reference' => $reference,
            'preview' => $preview,
            'academy_details' => $design['academy_details'] ?? '',
            'director_name' => $design['director_name'] ?? '',
            'teacher_name' => $record['teacher_name'] ?? '',
            'director_signature' => isset($design['director_signature']) ? base64_encode($design['director_signature']) : ($defaults['director_signature'] ?? ''),
            'teacher_signature' => isset($design['teacher_signature']) ? base64_encode($design['teacher_signature']) : ($defaults['teacher_signature'] ?? ''),
            'verification_url' => $verificationUrl,
        ]);
    }

    private function render(string $script, array $data): string
    {
        $input = json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $bundled = (getenv('USERPROFILE') ?: '') . '/.cache/codex-runtimes/codex-primary-runtime/dependencies/python/python.exe';
        $python = (string) env('reports.python', is_file($bundled) ? $bundled : 'python');
        $process = proc_open([$python, APPPATH . 'Libraries/' . $script], [
            0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', WRITEPATH . 'logs/report-renderer.log', 'a'],
        ], $pipes);
        if (! is_resource($process)) {
            throw new DomainException('The PDF generator could not start. Ask your administrator to check the PDF configuration.');
        }
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $pdf = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if (proc_close($process) !== 0 || ! is_string($pdf) || ! str_starts_with($pdf, '%PDF-')) {
            throw new DomainException('The PDF generator did not return a valid file. Try a different logo or contact your administrator.');
        }
        return $pdf;
    }
}
