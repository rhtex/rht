<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAccountNameAndSubTypeToBankAccounts extends Migration
{
    public function up()
    {
        $fields = [];

        if (!$this->db->fieldExists('account_name', 'bank_accounts')) {
            $fields['account_name'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'id',
            ];
        }

        if (!$this->db->fieldExists('account_sub_type', 'bank_accounts')) {
            $fields['account_sub_type'] = [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'account_type',
            ];
        }

        if (!empty($fields)) {
            $this->forge->addColumn('bank_accounts', $fields);
        }

        // Backfill existing accounts with sensible defaults
        $rows = $this->db->table('bank_accounts')->get()->getResultArray();
        foreach ($rows as $r) {
            $updates = [];
            if (empty($r['account_sub_type'])) {
                $updates['account_sub_type'] = ($r['account_type'] ?? 'Bank') === 'Cash' ? 'Cash in Hand' : 'Current Account';
            }
            if (empty($r['account_name'])) {
                if (($r['account_type'] ?? 'Bank') === 'Cash') {
                    $updates['account_name'] = !empty($r['bank_name']) ? $r['bank_name'] : 'Cash Account';
                } else {
                    $branch = !empty($r['branch_name']) && $r['branch_name'] !== 'N/A' ? ' - ' . $r['branch_name'] : '';
                    $updates['account_name'] = trim(($r['bank_name'] ?? 'Bank Account') . $branch);
                }
            }
            if (!empty($updates)) {
                $this->db->table('bank_accounts')->where('id', (int) $r['id'])->update($updates);
            }
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('account_name', 'bank_accounts')) {
            $this->forge->dropColumn('bank_accounts', 'account_name');
        }
        if ($this->db->fieldExists('account_sub_type', 'bank_accounts')) {
            $this->forge->dropColumn('bank_accounts', 'account_sub_type');
        }
    }
}
