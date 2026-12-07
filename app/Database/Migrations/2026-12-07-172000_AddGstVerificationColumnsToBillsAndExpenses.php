<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGstVerificationColumnsToBillsAndExpenses extends Migration
{
    public function up()
    {
        $tables = ['bills', 'expenses', 'invoices'];
        foreach ($tables as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }

            $fieldsToAdd = [];
            if (!$this->db->fieldExists('gst_filed_status', $table)) {
                $fieldsToAdd['gst_filed_status'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'Not Filed',
                ];
            }
            if (!$this->db->fieldExists('gst_filed_period', $table)) {
                $fieldsToAdd['gst_filed_period'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => true,
                ];
            }
            if (!$this->db->fieldExists('gst_filed_date', $table)) {
                $fieldsToAdd['gst_filed_date'] = [
                    'type' => 'DATE',
                    'null' => true,
                ];
            }
            if (!$this->db->fieldExists('gst_verified_by', $table)) {
                $fieldsToAdd['gst_verified_by'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ];
            }
            if (!$this->db->fieldExists('gst_verification_notes', $table)) {
                $fieldsToAdd['gst_verification_notes'] = [
                    'type' => 'TEXT',
                    'null' => true,
                ];
            }

            if (!empty($fieldsToAdd)) {
                $this->forge->addColumn($table, $fieldsToAdd);
            }
        }
    }

    public function down()
    {
        $cols = ['gst_filed_status', 'gst_filed_period', 'gst_filed_date', 'gst_verified_by', 'gst_verification_notes'];
        foreach (['bills', 'expenses', 'invoices'] as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            foreach ($cols as $col) {
                if ($this->db->fieldExists($col, $table)) {
                    $this->forge->dropColumn($table, $col);
                }
            }
        }
    }
}
