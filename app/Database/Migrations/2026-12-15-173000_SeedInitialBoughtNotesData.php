<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedInitialBoughtNotesData extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('bought_notes')) {
            return;
        }
        if ($this->db->table('bought_notes')->countAllResults() > 0) {
            return;
        }

        $rows = [
            // September 2026 (23 entries)
            ['2026-09-01', '174', 'Jagadeesh', 5, 24400.00],
            ['2026-09-02', '175', 'Semi Ganesan', 10, 9900.00],
            ['2026-09-03', '176', 'Gandhi Periyasamy', 6, 9540.00],
            ['2026-09-04', '177', 'Veni', 3, 5550.00],
            ['2026-09-05', '178', 'Jagadeesh', 4, 19400.00],
            ['2026-09-05', '179', 'Vaithilingam', 2, 7200.00],
            ['2026-09-07', '180', 'Palanisamy Ponni', 6, 25300.00],
            ['2026-09-08', '181', 'Gandhi Periyasamy', 2, 7200.00],
            ['2026-09-09', '182', 'Jagadeesh', 3, 14550.00],
            ['2026-09-10', '183', 'Palanisamy Ponni', 4, 15600.00],
            ['2026-09-10', '184', 'Selvam', 6, 9540.00],
            ['2026-09-11', '185', 'Chandramohan', 21, 17850.00],
            ['2026-09-12', '186', 'Sivaprakasam', 92, 81880.00],
            ['2026-09-13', '187', 'Pattanam Selvaraj', 12, 9480.00],
            ['2026-09-15', '188', 'Palanisamy Ponni', 8, 31200.00],
            ['2026-09-17', '189', 'Palanisamy Ponni', 3, 11700.00],
            ['2026-09-18', '190', 'Meenatchi', 4, 6360.00],
            ['2026-09-19', '191', 'Palanisamy Ponni', 4, 15600.00],
            ['2026-09-21', '192', 'Palanisamy Kozhinjipatty', 2, 7800.00],
            ['2026-09-22', '193', 'Vaithilingam', 2, 7200.00],
            ['2026-09-24', '194', 'Sivaprakasam', 28, 24935.00],
            ['2026-09-26', '195', 'Jagadeesh', 3, 14550.00],
            ['2026-09-29', '196', 'Jagadeesh', 1, 4850.00],

            // October 2026 (19 entries)
            ['2026-10-01', '197', 'Sivaprakasam', 91, 82180.00],
            ['2026-10-01', '198', 'Vaithilingam', 2, 7200.00],
            ['2026-10-01', '199', 'V. periyasamy', 6, 9840.00],
            ['2026-10-02', '200', 'Muthukumar', 6, 9540.00],
            ['2026-10-03', '201', 'Palanisamy', 5, 19250.00],
            ['2026-10-03', '202', 'Palanisamy Kozhinjipatty', 3, 11550.00],
            ['2026-10-03', '203', 'Palanisamy', 7, 26950.00],
            ['2026-10-03', '204', 'Semi Ganesan', 8, 8160.00],
            ['2026-10-07', '205', 'Ramadas', 6, 9840.00],
            ['2026-10-07', '206', 'Veni', 4, 7600.00],
            ['2026-10-08', '207', 'Kannan', 2, 9800.00],
            ['2026-10-09', '208', 'Palanisamy', 8, 30800.00],
            ['2026-10-09', '209', 'Sivaprakasam', 60, 54020.00],
            ['2026-10-12', '210', 'R. Arunachalam', 6, 9840.00],
            ['2026-10-13', '211', 'Sivaprakasam', 28, 24870.00],
            ['2026-10-13', '212', 'K. Sivamani', 47, 232650.00],
            ['2026-10-15', '213', 'Loganayagi', 83, 78903.00],
            ['2026-10-20', '214', 'Valarmathi', 6, 9840.00],
            ['2026-10-24', '215', 'Sivaprakasam', 41, 37490.00],
        ];

        $now   = date('Y-m-d H:i:s');
        $batch = [];
        foreach ($rows as [$date, $inv, $name, $qty, $amt]) {
            $batch[] = [
                'period'        => substr($date, 0, 7),
                'entry_date'    => $date,
                'invoice_no'    => $inv,
                'supplier_name' => $name,
                'qty'           => $qty,
                'amount'        => $amt,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        $this->db->table('bought_notes')->insertBatch($batch);
    }

    public function down()
    {
        if ($this->db->tableExists('bought_notes')) {
            $this->db->table('bought_notes')->whereIn('period', ['2026-09', '2026-10'])->delete();
        }
    }
}
