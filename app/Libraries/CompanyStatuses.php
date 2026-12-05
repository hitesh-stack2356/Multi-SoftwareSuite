<?php

namespace App\Libraries;

class CompanyStatuses
{
    public const RECORDS = ['active' => 'Working', 'inactive' => 'On hold', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    public const PAYMENTS = ['Pending' => 'pending', 'Partially paid' => 'partial', 'Paid' => 'completed', 'On hold' => 'neutral', 'Cancelled' => 'cancelled'];
    public const COLORS = [
        'pending' => '#895900', 'partial' => '#214a8f', 'completed' => '#126141', 'neutral' => '#475569',
        'cancelled' => '#9c263b', 'active' => '#214a8f', 'inactive' => '#895900',
    ];
    public const ROLES = [
        'principal' => 'Principal', 'director' => 'Director', 'administrator' => 'Administrator',
        'teacher' => 'Teacher', 'trainer' => 'Trainer', 'coordinator' => 'Coordinator',
        'accountant' => 'Accountant', 'receptionist' => 'Receptionist', 'counselor' => 'Counselor',
        'hr_manager' => 'HR Manager', 'office_assistant' => 'Office Assistant',
    ];

    public static function load(?string $stored): array
    {
        $saved = json_decode($stored ?? '', true);
        $settings = [];
        foreach (['records' => self::RECORDS, 'payments' => self::PAYMENTS, 'roles' => self::ROLES] as $group => $choices) {
            foreach ($choices as $key => $label) {
                $id = $group === 'payments' ? $label : $key;
                $color = $saved[$group][$id]['color'] ?? '';
                $settings[$group][$id] = [
                    'label' => $saved[$group][$id]['label'] ?? ($group === 'payments' ? $key : $label),
                    'color' => preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? $color : (self::COLORS[$id] ?? '#6335b4'),
                    'enabled' => $saved[$group][$id]['enabled'] ?? true,
                    'default' => $saved[$group][$id]['default'] ?? false,
                ];
            }
            foreach ($saved[$group] ?? [] as $key => $choice) {
                if (preg_match('/^custom_[a-f0-9]{16}$/D', $key)) {
                    $settings[$group][$key] = $choice;
                }
            }
            if ($group === 'records') {
                $settings[$group]['custom_0000000000000001'] ??= [
                    'label' => 'Rejected', 'color' => self::COLORS['cancelled'],
                    'enabled' => true, 'default' => false, 'base' => 'inactive',
                ];
            }
        }
        return $settings;
    }
}
