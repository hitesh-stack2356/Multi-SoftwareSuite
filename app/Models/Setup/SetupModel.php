<?php

namespace App\Models\Setup;

use CodeIgniter\Model;

// Company ki status aur form field settings save karta hai.
class SetupModel extends Model
{
    protected $table = 'companies';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = ['status_settings', 'form_field_settings'];

    private const COMPANY_COLUMNS = [
        'name', 'brand_name', 'brand_text_color', 'brand_marquee', 'brand_name_position',
        'logo_type', 'status_settings', 'form_field_settings',
    ];

    // Sirf maange gaye company settings fields laata hai.
    public function companySettings(int $companyId, array $columns): ?array
    {
        $columns = array_values(array_intersect($columns, self::COMPANY_COLUMNS));
        if ($columns === []) {
            return null;
        }

        return $this->db->table($this->table)->select(implode(', ', $columns))
            ->where('id', $companyId)->get()->getRowArray();
    }

    // Status setting ko tabhi save karta hai jab kisi aur ne use beech me na badla ho.
    public function saveStatusSettings(int $companyId, string $oldSettings, array $settings): bool
    {
        $updated = $this->db->table($this->table)->where('id', $companyId)
            ->where('status_settings', $oldSettings)
            ->update(['status_settings' => json_encode($settings, JSON_THROW_ON_ERROR)]);

        return $updated && $this->db->affectedRows() === 1;
    }

    // Form settings lock karke update karta hai, taaki doosri setting overwrite na ho.
    public function saveFormFieldRules(int $companyId, string $module, string $type, array $rules): bool
    {
        $this->db->transStart();
        $company = $this->db->query(
            'SELECT form_field_settings FROM companies WHERE id = ? FOR UPDATE',
            [$companyId]
        )->getRowArray();

        if ($company === null) {
            $this->db->transRollback();
            return false;
        }

        $settings = json_decode($company['form_field_settings'] ?? '', true);
        $settings = is_array($settings) ? $settings : [];
        $settings[$module][$type] = $rules;
        $this->db->table($this->table)->where('id', $companyId)
            ->update(['form_field_settings' => json_encode($settings, JSON_THROW_ON_ERROR)]);

        return $this->db->transComplete();
    }
}
