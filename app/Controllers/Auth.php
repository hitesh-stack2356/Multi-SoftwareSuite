<?php
// Hinglish controller guide: basic application authentication/login/logout requests handle karta hai.
namespace App\Controllers;

use App\Models\User_model;
use CodeIgniter\Controller;

class Auth extends Controller
{
    protected $userModel;

    public function __construct()
    {
        helper(['form', 'url']);
        $this->userModel = new User_model();
    }

    private function globalData(): array
    {
        return [
            'base_url' => base_url(),
            'session'  => session(),
        ];
    }

    public function index()
    {
        $data = $this->globalData();
        return view('login', $data);
    }

    public function login()
    {
        $session  = session();
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');

        $user = $this->userModel->checkUser($username, $password);

        if ($user) { $session->set(['username'    => $user['username'], 'isLoggedIn'  => true,]);

            return redirect()->to(base_url('marksheet'));
        }

        $session->setFlashdata('msg', 'Invalid Username or Password');
        return redirect()->to(base_url('/'));
    }

    //  Logout
    public function logout()
    {
        session()->destroy();
        return redirect()->to(base_url('/'));
    }
}
