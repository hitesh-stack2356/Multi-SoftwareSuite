<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDelegatedModulePermissions extends Migration
{
    public function up()
    {
        // Hinglish: child login ko parent account aur page/action ke limited grants se link karta hai.
        $this->forge->addColumn('portal_accounts', [
            'parent_account_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'company_id'],
            'delegated_permissions' => ['type' => 'TEXT', 'null' => true, 'after' => 'demo_modules'],
        ]);
        $this->db->query('ALTER TABLE portal_accounts ADD INDEX portal_accounts_parent_fk (parent_account_id),
            ADD CONSTRAINT portal_accounts_parent_fk FOREIGN KEY (parent_account_id) REFERENCES portal_accounts(id) ON DELETE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE portal_accounts DROP FOREIGN KEY portal_accounts_parent_fk, DROP INDEX portal_accounts_parent_fk');
        $this->forge->dropColumn('portal_accounts', ['parent_account_id', 'delegated_permissions']);
    }
}
