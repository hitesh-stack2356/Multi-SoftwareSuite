<?php

namespace App\Models\School;

use CodeIgniter\Model;

// School ki classes, company details aur marksheet records laata hai.
class SchoolModel extends Model
{
    protected $table = 'school_exam_results';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = [];

    // Marksheet par dikhne wale school ke naam aur certificate details laata hai.
    public function companyForResults(int $companyId): array
    {
        return $this->db->table('companies')
            ->select('name, brand_name, logo, logo_type, brand_name_position, brand_text_color, brand_marquee, certificate_issuer, certificate_registration_line, certificate_school_number')
            ->where('id', $companyId)->get()->getRowArray() ?? [];
    }

    // Is school ki active classes ko grade order me laata hai.
    public function classesForCompany(int $companyId): array
    {
        return array_column($this->db->table('lms_courses')->select('id, title, school_grade_level')
            ->where(['company_id' => $companyId, 'archived' => 0])
            ->where('school_grade_level IS NOT NULL', null, false)
            ->orderBy('school_grade_level')->get()->getResultArray(), null, 'id');
    }

    // Marksheet ke saath student aur class ki details laane wali query banata hai.
    public function resultsForCompany(int $companyId)
    {
        return $this->db->table('school_exam_results r')
            ->select('r.*, s.title AS student_name, s.field_student_code, s.field_father_s_name, s.field_phone, s.field_address, s.student_photo, c.title AS class_name, c.school_grade_level AS class_grade_level, n.title AS next_class')
            ->join('lms_students s', 's.id = r.student_id AND s.company_id = r.company_id')
            ->join('lms_courses c', 'c.id = r.class_id AND c.company_id = r.company_id')
            ->join('lms_courses n', 'n.id = r.promoted_class_id AND n.company_id = r.company_id', 'left')
            ->where('r.company_id', $companyId);
    }
}
