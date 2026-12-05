<?php

namespace App\Controllers\School;

use App\Controllers\Mlm\Mlm;


use CodeIgniter\Exceptions\PageNotFoundException;

class Documents extends Mlm
{
    private const FILE_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function files()
    {
        $account = $this->documentAdmin();
        if ($account === null) {
            return $this->index();
        }
        $companyId = (int) $account['company_id'];
        $db = db_connect();
        $students = array_column($db->table('lms_students')->select('id, title, field_student_code')
            ->where(['company_id' => $companyId, 'archived' => 0])->orderBy('title')->get()->getResultArray(), null, 'id');
        if (strtolower($this->request->getMethod()) === 'post') {
            $student = $students[$this->field('student')] ?? null;
            if ($student === null) {
                return redirect()->to(site_url('mlm/school/documents'))->with('mlm_error', 'Choose an active student.');
            }
            $back = redirect()->to(site_url('mlm/school/documents') . '?student=' . (int) $student['id'])->withCookies();
            $title = $this->field('title');
            $file = $this->request->getFile('document');
            $mime = $file !== null && $file->isValid() ? $file->getMimeType() : '';
            if ($title === '' || !mb_check_encoding($title, 'UTF-8') || mb_strlen($title) > 160
                || !isset(self::FILE_TYPES[$mime]) || $file->getSize() < 1 || $file->getSize() > 2 * 1024 * 1024) {
                return $back->withInput()->with('mlm_error', 'Enter a document name and choose a PDF, JPEG, PNG or WebP up to 2 MB.');
            }
            $bytes = file_get_contents($file->getTempName());
            if ($bytes === false || !$db->table('school_student_documents')->insert([
                'company_id' => $companyId, 'student_id' => $student['id'], 'title' => $title,
                'filename' => 'student-document.' . self::FILE_TYPES[$mime],
                'mime_type' => $mime, 'uploaded_at' => date('Y-m-d H:i:s'), 'file_data' => $bytes,
            ])) {
                return $back->withInput()->with('mlm_error', 'The document could not be saved.');
            }
            return $back->with('mlm_success', 'Student document uploaded.');
        }

        $selected = $this->request->getGet('student');
        $student = is_string($selected) ? ($students[$selected] ?? null) : null;
        $documents = $student === null ? [] : $db->table('school_student_documents')
            ->select('id, title, filename, uploaded_at')->where(['company_id' => $companyId, 'student_id' => $student['id']])
            ->orderBy('id', 'DESC')->get()->getResultArray();
        $company = $db->table('companies')->select('name, brand_name, brand_text_color, brand_name_position, brand_marquee, logo_type')
            ->where('id', $companyId)->get()->getRowArray();
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setBody(view('mlm/school/student_documents', compact('account', 'company', 'students', 'student', 'documents')));
    }

    public function downloadFile(string $id)
    {
        $account = $this->documentAdmin();
        if ($account === null) {
            return $this->index();
        }
        $file = db_connect()->table('school_student_documents d')->select('d.filename, d.mime_type, d.file_data')
            ->join('lms_students s', 's.id = d.student_id AND s.company_id = d.company_id')
            ->where(['d.id' => $id, 'd.company_id' => $account['company_id'], 's.archived' => 0])->get()->getRowArray();
        if ($file === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->setContentType($file['mime_type'])
            ->setHeader('Content-Disposition', 'attachment; filename="' . $file['filename'] . '"')
            ->setHeader('Cache-Control', 'no-store')->setHeader('X-Content-Type-Options', 'nosniff')->setBody($file['file_data']);
    }

    private function documentAdmin(): ?array
    {
        $account = $this->account();
        if ($account !== null && ($account['company_id'] === null || $account['member_id'] !== null)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }
}
