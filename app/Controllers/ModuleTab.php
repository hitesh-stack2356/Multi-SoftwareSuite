<?php

namespace App\Controllers;

// Har module tab ko uska naam deta hai, aur common list/save kaam chalata hai.
abstract class ModuleTab extends CompanyRecords
{
    protected string $moduleName;

    // Is tab ka dashboard kholta hai.
    public function tabDashboard()
    {
        return parent::dashboard($this->moduleName);
    }

    // Is tab ki list aur form kholta hai.
    public function tabRecords(string $type)
    {
        return parent::records($this->moduleName, $type);
    }

    // Is tab ka naya ya badla hua record save karta hai.
    public function saveTabRecord(string $type)
    {
        return parent::save($this->moduleName, $type);
    }
}
