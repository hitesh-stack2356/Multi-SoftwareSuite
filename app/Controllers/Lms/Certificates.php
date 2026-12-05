<?php

namespace App\Controllers\Lms;

use App\Controllers\Shared;


use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\CompanyStatuses;
use App\Models\Mlm\MlmOperations;
use App\Libraries\SchoolSpreadsheet;

// School aur course certificates.
class Certificates extends Shared
{
    // Certificate ko kholne ya download karne deta hai.
    public function certificatePdf(string $id, string $mode = 'download')
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $preview = $mode === 'preview';
        $query = $this->recordsQuery($account, 'lms', 'certificates')->where(['id' => $id, 'archived' => 0, 'record_status' => 'completed']);
        $certificate = $query->get()->getRowArray();
        if ($certificate === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $company = db_connect()->table('companies')->select('name, brand_name, certificate_issuer, certificate_registration_line, certificate_school_number, certificate_images, certificate_artwork_layout, certificate_default_theme, certificate_custom_themes, logo')
            ->where('id', $account['company_id'])->get()->getRowArray();
        $reference = 'CERT-' . $account['company_id'] . '-' . $certificate['id'];
        $verificationUrl = '';
        if ($certificate['record_status'] === 'completed') {
            if (empty($certificate['verification_key'])) {
                $this->recordsQuery($account, 'lms', 'certificates')->where('id', $id)->where('verification_key', null)
                    ->update(['verification_key' => bin2hex(random_bytes(20))]);
                $certificate['verification_key'] = $this->recordsQuery($account, 'lms', 'certificates')
                    ->select('verification_key')->where('id', $id)->get()->getRowArray()['verification_key'];
            }
            $path = 'verify-certificate/' . $certificate['verification_key'];
            $publicBase = rtrim((string) env('certificate.verificationBaseUrl', ''), '/');
            $verificationUrl = filter_var($publicBase, FILTER_VALIDATE_URL)
                && in_array(parse_url($publicBase, PHP_URL_SCHEME), ['http', 'https'], true)
                ? $publicBase . '/' . $path : site_url($path);
        }
        try {
            $design = db_connect()->table('lms_certificate_designs')->where('certificate_id', $id)->get()->getRowArray() ?? [];
            if (! empty($certificate['enrolment_id'])) {
                $admission = $this->certificateAdmission($account, (string) $certificate['enrolment_id']);
                if ($admission !== []) {
                    foreach (['title', 'field_admission_number', 'field_course', 'field_joining_date', 'field_end_date', 'field_duration_months', 'field_batch'] as $column) {
                        if (array_key_exists($column, $admission)) {
                            $certificate[$column] = $admission[$column];
                        }
                    }
                    $certificate['teacher_name'] = $admission['teacher_name'];
                }
            }
            $certificate['father_name'] = $this->certificateFatherName($certificate);
            $certificate['subject'] = implode(', ', array_column($this->recordsQuery($account, 'lms', 'subjects')
                ->select('title')->where('field_course', $certificate['field_course'])->where('archived', 0)
                ->orderBy('title')->get()->getResultArray(), 'title'));
            $pdf = (new \App\Libraries\MlmReportPdf())->certificate($certificate, $company, $reference, $design, $preview, $verificationUrl);
        } catch (\Throwable $error) {
            log_message('error', 'Certificate PDF: ' . $error->getMessage());
            return redirect()->to(site_url('mlm/modules/lms/certificates') . '?view=' . $id)
                ->with('mlm_error', 'Certificate PDF could not be generated. Check the company logo and PDF configuration.');
        }
        if (! $preview) {
            $this->recordsQuery($account, 'lms', 'certificates')->where('id', $id)
                ->set('generation_count', 'generation_count + 1', false)->update();
        }
        $disposition = $preview ? 'inline' : 'attachment';
        return $this->response->setContentType('application/pdf')->setHeader('Cache-Control', 'no-store')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $reference . ($preview ? '-preview' : '') . '.pdf"')->setBody($pdf);
    }

    // Certificate number check karta hai.
    public function verifyCertificate(string $key)
    {
        if (! preg_match('/^[a-f0-9]{40}$/D', $key)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $certificate = db_connect()->table('lms_certificates c')->select(
            'c.id, c.company_id, c.title, c.field_admission_number, c.field_course, c.field_joining_date, c.field_end_date, c.field_duration_months, c.generation_count, d.issuer, d.academy_details, d.assessment_grade, d.certificate_type, co.name, co.brand_name, co.certificate_issuer'
        )->join('companies co', 'co.id = c.company_id')
            ->join('lms_certificate_designs d', 'd.certificate_id = c.id', 'left')
            ->where(['c.verification_key' => $key, 'c.record_status' => 'completed', 'c.archived' => 0])
            ->get()->getRowArray();
        if ($certificate === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $certificate['father_name'] = $this->certificateFatherName($certificate);
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/lms/certificate_verify', compact('certificate')));
    }

    // Certificate ke liye image taiyar karta hai.
    public function certificateScreenshot(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index();
        }
        $row = $this->recordsQuery($account, 'lms', 'certificates')
            ->select('lms_certificate_designs.share_screenshot')
            ->join('lms_certificate_designs', 'lms_certificate_designs.certificate_id = lms_certificates.id')
            ->where('lms_certificates.id', $id)->get()->getRowArray();
        if (empty($row['share_screenshot'])) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->setContentType('image/webp')->setHeader('Cache-Control', 'no-store')
            ->setHeader('Content-Disposition', 'attachment; filename="certificate-screenshot.webp"')->setBody($row['share_screenshot']);
    }

    // Certificate ka design save karta hai.
    public function saveCertificateDesign(string $id)
    {
        $account = $this->moduleAccount();
        if ($account === null) {
            return $this->index()->withCookies();
        }
        // Hinglish: certificate stamp/logo branding sirf company owner/admin edit kar sakta hai.
        if ($account['member_id'] !== null) {
            return redirect()->to(site_url('mlm/modules/lms/certificates') . '?view=' . (int) $id)
                ->withCookies()->with('mlm_error', 'Stamp aur mohar branding sirf owner edit kar sakta hai.');
        }
        $db = db_connect();
        $back = redirect()->to(site_url('mlm/modules/lms/certificates') . '?edit=' . $id . '#certificate-office')->withCookies();
        $db->transBegin();
        try {
            $record = $db->query(
                'SELECT id FROM lms_certificates WHERE id = ? AND company_id = ? AND archived = 0 FOR UPDATE',
                [$id, $account['company_id']]
            )->getRowArray();
            if ($record === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            [$design, $message] = $this->certificateOfficeInput($id);
            $saved = $db->table('lms_certificate_designs')->upsert($design + ['certificate_id' => $id])
                && $this->recordsQuery($account, 'lms', 'certificates')->where('id', $id)
                    ->update(['share_message' => $message, 'updated_at' => date('Y-m-d H:i:s')]);
            if (! $saved || ! $db->transStatus() || ! $db->transCommit()) {
                throw new \DomainException('Certificate design could not be saved.');
            }
        } catch (\DomainException $error) {
            $db->transRollback();
            return $back->with('mlm_error', $error->getMessage());
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
        return $back->with('mlm_success', 'Certificate design and artwork saved. Generate a new PDF to see the changes.');
    }
}
