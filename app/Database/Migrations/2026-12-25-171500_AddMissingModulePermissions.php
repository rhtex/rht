<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMissingModulePermissions extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        $catalog = [
            [
                'module_name' => 'Spinning Mills',
                'module_slug' => 'spinning_mills',
                'perms'       => [
                    ['permission_key' => 'spinning_mill.view',   'permission_name' => 'View Spinning Mills'],
                    ['permission_key' => 'spinning_mill.create', 'permission_name' => 'Create Spinning Mill'],
                    ['permission_key' => 'spinning_mill.edit',   'permission_name' => 'Edit Spinning Mill'],
                    ['permission_key' => 'spinning_mill.delete', 'permission_name' => 'Delete Spinning Mill'],
                ],
            ],
            [
                'module_name' => 'Amazon E-Commerce',
                'module_slug' => 'amazon_ecommerce',
                'perms'       => [
                    ['permission_key' => 'amazon_ecommerce.view',   'permission_name' => 'View Amazon E-Commerce'],
                    ['permission_key' => 'amazon_ecommerce.create', 'permission_name' => 'Create Amazon Orders/Credits'],
                    ['permission_key' => 'amazon_ecommerce.edit',   'permission_name' => 'Edit/Sync Amazon E-Commerce'],
                    ['permission_key' => 'amazon_ecommerce.delete', 'permission_name' => 'Delete Amazon Records'],
                ],
            ],
            [
                'module_name' => 'GST Verification',
                'module_slug' => 'gst_verification',
                'perms'       => [
                    ['permission_key' => 'gst_verification.view', 'permission_name' => 'View GST Verification'],
                    ['permission_key' => 'gst_verification.edit', 'permission_name' => 'Update GST Verification'],
                ],
            ],
            [
                'module_name' => 'All Tracking',
                'module_slug' => 'all_tracking',
                'perms'       => [
                    ['permission_key' => 'all_tracking.view',   'permission_name' => 'View All Tracking'],
                    ['permission_key' => 'all_tracking.create', 'permission_name' => 'Create Custom Tracking'],
                    ['permission_key' => 'all_tracking.edit',   'permission_name' => 'Edit Tracking Status'],
                    ['permission_key' => 'all_tracking.delete', 'permission_name' => 'Delete Custom Tracking'],
                ],
            ],
            [
                'module_name' => 'Print Labels',
                'module_slug' => 'print_labels',
                'perms'       => [
                    ['permission_key' => 'print_label.view', 'permission_name' => 'View & Print Labels'],
                ],
            ],
        ];

        $adminRoles = $this->db->table('roles')
            ->whereIn('role_name', ['admin', 'Admin', 'Super Admin', 'super_admin'])
            ->get()
            ->getResultArray();
        $adminRoleIds = array_map(static fn($r) => (int) $r['id'], $adminRoles);
        if (empty($adminRoleIds)) {
            $adminRoleIds = [1];
        }

        foreach ($catalog as $entry) {
            $module = $this->db->table('modules')->where('module_slug', $entry['module_slug'])->get()->getRowArray();
            if (!$module) {
                $this->db->table('modules')->insert([
                    'module_name' => $entry['module_name'],
                    'module_slug' => $entry['module_slug'],
                    'status'      => 'active',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $moduleId = (int) $this->db->insertID();
            } else {
                $moduleId = (int) $module['id'];
            }

            foreach ($entry['perms'] as $p) {
                $existing = $this->db->table('permissions')->where('permission_key', $p['permission_key'])->get()->getRowArray();
                if (!$existing) {
                    $this->db->table('permissions')->insert([
                        'permission_key'  => $p['permission_key'],
                        'permission_name' => $p['permission_name'],
                        'module_id'       => $moduleId,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                    $permId = (int) $this->db->insertID();
                } else {
                    $permId = (int) $existing['id'];
                }

                foreach ($adminRoleIds as $roleId) {
                    $rpExists = $this->db->table('role_permissions')
                        ->where('role_id', $roleId)
                        ->where('permission_id', $permId)
                        ->countAllResults();
                    if ($rpExists === 0) {
                        $this->db->table('role_permissions')->insert([
                            'role_id'       => $roleId,
                            'permission_id' => $permId,
                        ]);
                    }
                }
            }
        }
    }

    public function down()
    {
        $keys = [
            'spinning_mill.view', 'spinning_mill.create', 'spinning_mill.edit', 'spinning_mill.delete',
            'amazon_ecommerce.view', 'amazon_ecommerce.create', 'amazon_ecommerce.edit', 'amazon_ecommerce.delete',
            'gst_verification.view', 'gst_verification.edit',
            'all_tracking.view', 'all_tracking.create', 'all_tracking.edit', 'all_tracking.delete',
            'print_label.view',
        ];
        $perms = $this->db->table('permissions')->whereIn('permission_key', $keys)->get()->getResultArray();
        $permIds = array_map(static fn($p) => (int) $p['id'], $perms);
        if (!empty($permIds)) {
            $this->db->table('role_permissions')->whereIn('permission_id', $permIds)->delete();
            $this->db->table('permissions')->whereIn('id', $permIds)->delete();
        }
        $this->db->table('modules')->whereIn('module_slug', [
            'spinning_mills', 'amazon_ecommerce', 'gst_verification', 'all_tracking', 'print_labels',
        ])->delete();
    }
}
