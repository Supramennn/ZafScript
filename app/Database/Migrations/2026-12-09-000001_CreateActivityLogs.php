<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateActivityLogs extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INTEGER', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kategori'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'sistem'],
            'tingkat'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'info'],
            'peristiwa'  => ['type' => 'VARCHAR', 'constraint' => 60],
            'pesan'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'aktor'      => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'metode'     => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'path'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'referensi'  => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'metadata'   => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('created_at');
        $this->forge->addKey('kategori');
        $this->forge->addKey('tingkat');
        $this->forge->addKey('peristiwa');
        $this->forge->createTable('activity_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('activity_logs', true);
    }
}
