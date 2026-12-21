<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmployeeRoleToEmployees extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('employees') && !$this->db->fieldExists('employee_role', 'employees')) {
            $this->forge->addColumn('employees', [
                'employee_role' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                    'default'    => 'Staff',
                    'after'      => 'employment_type',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('employees') && $this->db->fieldExists('employee_role', 'employees')) {
            $this->forge->dropColumn('employees', 'employee_role');
        }
    }
}
