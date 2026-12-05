<?php
namespace App\Models;

use CodeIgniter\Model;

class User_model extends Model
{
    protected $table = 'users'; // Database table name
    protected $primaryKey = 'users_id'; // Primary key
    protected $allowedFields = ['username', 'password']; // Allowed columns for insert/update

    //  Read / Get data
    public function read($condition = null)
    {
        if ($condition) {
            return $this->where($condition)->findAll();
        } else {
            return $this->findAll();
        }
    }

    //  Insert record
    public function create($data)
    {
        return $this->insert($data);
    }

    //  Update record
    public function change($id, $data)
    {
        return $this->update($id, $data);
    }

    //  Delete record
    public function remove($id)
    {
        return $this->delete($id);
    }

    //  Check user for login (optional, like your Auth example)
    public function checkUser($username, $password)
    {
        return $this->where(['username' => $username, 'password' => $password])->first();
    }
}
