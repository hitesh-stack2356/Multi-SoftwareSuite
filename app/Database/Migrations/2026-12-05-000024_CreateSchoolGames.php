<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSchoolGames extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS school_games (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            company_id INT UNSIGNED NOT NULL,
            title VARCHAR(160) NOT NULL,
            record_status ENUM('active','inactive','completed') NOT NULL DEFAULT 'active',
            custom_status VARCHAR(32) NULL,
            details TEXT NOT NULL,
            archived BOOLEAN NOT NULL DEFAULT FALSE,
            updated_at DATETIME NOT NULL,
            field_student VARCHAR(250) NULL,
            field_class VARCHAR(250) NULL,
            field_section VARCHAR(250) NULL,
            field_game_sport VARCHAR(250) NULL,
            field_event_date DATE NULL,
            field_achievement_position VARCHAR(250) NULL,
            field_participation_status VARCHAR(250) NULL,
            INDEX school_game_records (company_id, archived, id),
            INDEX school_game_participants (company_id, field_student, field_participation_status),
            FOREIGN KEY (company_id) REFERENCES companies(id)
        ) ENGINE=InnoDB");
    }

    public function down()
    {
        $this->forge->dropTable('school_games', true);
    }
}
