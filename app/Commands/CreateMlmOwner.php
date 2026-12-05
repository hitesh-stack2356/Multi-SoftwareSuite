<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CreateMlmOwner extends BaseCommand
{
    protected $group = 'MLM';
    protected $name = 'mlm:owner';
    protected $description = 'Create a platform owner with a randomly generated password.';
    protected $usage = 'mlm:owner <email>';

    public function run(array $params)
    {
        $email = strtolower(trim($params[0] ?? ''));
        if (strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Usage: php spark mlm:owner <email>');

            return EXIT_ERROR;
        }

        $accounts = db_connect()->table('portal_accounts');
        if ($accounts->where('email', $email)->countAllResults() > 0) {
            CLI::error('This email already has an MLM login.');

            return EXIT_ERROR;
        }

        $password = bin2hex(random_bytes(20));
        if (! $accounts->insert(['email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)])) {
            CLI::error('The owner account could not be created.');

            return EXIT_ERROR;
        }

        CLI::write('Save this owner password in your password manager: ' . $password);
    }
}
