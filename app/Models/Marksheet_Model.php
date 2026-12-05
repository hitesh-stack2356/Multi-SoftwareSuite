<?php

namespace App\Models;

use CodeIgniter\Model;

class Marksheet_Model extends Model
{
    protected $table = 'students';
    protected $primaryKey = 'student_id';
    protected $allowedFields = [
        'student_id',
        'student_name',
        'roll_no',
        'class',
        'section',
    ];

    public function read($condition = null)
    {
        $builder = $this->db->table($this->table);

        if (!empty($condition)) {
            $builder->where($condition);
        }

        return $builder->get();
    }

    public function create($data)
    {
        return $this->insert($data);
    }

    public function change($id, $data)
    {
        return $this->update($id, $data);
    }

    public function remove($id)
    {
        return $this->delete($id);
    }
}
