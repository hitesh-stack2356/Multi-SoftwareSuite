<?php

namespace App\Controllers;

use App\Models\Marksheet_Model;
use CodeIgniter\Controller;

class Marksheet extends Controller
{
    protected $Marksheet_Model;
    protected $session;

    public function __construct()
    {
        $this->Marksheet_Model = new Marksheet_Model();
        $this->session = session();

        // CI4 redirect must use response object
        if (!$this->session->get('username')) {
            return redirect()->to(base_url())->send();
        }
    }

    private function setFlash($status, $action)
    {
        if ($status) {
            $this->session->setFlashdata('msg_class', 'alert-success');
            $this->session->setFlashdata('msg', "Record {$action} successfully.");
        } else {
            $this->session->setFlashdata('msg_class', 'alert-danger');
            $this->session->setFlashdata('msg', "Failed to {$action} record.");
        }
    }

    // ================================
    // LIST PAGE
    // ================================
    public function index()
    {
        $data = [
            'main_content' => 'marksheet/index',
            'base_url'     => base_url(),
            'username'     => $this->session->get('username'),
            'result'       => $this->Marksheet_Model->read()->getResult(),
        ];

        return view('common/template', $data);
    }

    // ================================
    // FORM PAGE
    // ================================
    public function form($student_id = null)
    {
        $data = [
            'main_content' => 'marksheet/form',
            'base_url'     => base_url(),
        ];

        if (!empty($student_id)) {
            $condition = ['student_id' => $student_id];
            $data['row'] = $this->Marksheet_Model->read($condition)->getRow();
        }

        return view('common/template', $data);
    }

    // ================================
    // SAVE (Add / Update)
    // ================================
    public function save()
    {
        $request = service('request');
        $student_id = $request->getPost('student_id');
        $data = [
            'student_name' => $request->getPost('student_name'),
            'roll_no'      => $request->getPost('roll_no'),
            'class'        => $request->getPost('class'),
            'section'      => $request->getPost('section'),
        ];

        if ($student_id) {
            $update = $this->Marksheet_Model->change($student_id, $data);
            $this->setFlash($update, 'updated');
        } else {
            $insert = $this->Marksheet_Model->create($data);
            $this->setFlash($insert, 'added');
        }

        return redirect()->to(base_url('marksheet'));
    }

    // ================================
    // DELETE RECORD
    // ================================
    public function delete($student_id = null)
    {
        if ($student_id) {
            $delete = $this->Marksheet_Model->remove($student_id);
            $this->setFlash($delete, 'deleted');
        }

        return redirect()->to(base_url('marksheet'));
    }
}
