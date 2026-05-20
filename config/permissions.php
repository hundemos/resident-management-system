<?php
// config/permissions.php - RBAC PERMISSIONS MATRIX

class Permissions
{

    // Define permissions for each role
    private $permissions = [
        'super_admin' => [
            'dashboard' => ['view', 'manage'],
            'residents' => ['view', 'add', 'edit', 'delete', 'export'],
            'houses' => ['view', 'add', 'edit', 'delete'],
            'families' => ['view', 'add', 'edit', 'delete'],
            'documents' => ['view', 'upload', 'verify', 'delete'],
            'users' => ['view', 'add', 'edit', 'delete', 'assign_roles'],
            'id_cards' => ['view', 'issue', 'renew', 'revoke'],
            'notifications' => ['view', 'send', 'configure'],
            'payments' => ['view', 'manage', 'refund'],
            'reports' => ['view', 'generate', 'export'],
            'settings' => ['view', 'edit'],
            'logs' => ['view', 'export']
        ],

        'kebele_manager' => [
            'dashboard' => ['view'],
            'residents' => ['view', 'add', 'edit', 'export'],
            'houses' => ['view', 'add', 'edit'],
            'families' => ['view', 'add', 'edit'],
            'documents' => ['view', 'upload', 'verify'],
            'users' => ['view', 'add'],
            'id_cards' => ['view', 'issue', 'renew'],
            'notifications' => ['view', 'send'],
            'reports' => ['view', 'generate'],
            'settings' => ['view']
        ],

        'registration_officer' => [
            'dashboard' => ['view'],
            'residents' => ['view', 'add', 'edit'],
            'houses' => ['view', 'add'],
            'families' => ['view', 'add'],
            'documents' => ['view', 'upload'],
            'id_cards' => ['view', 'issue'],
            'notifications' => ['view']
        ],

        'data_entry' => [
            'dashboard' => ['view'],
            'residents' => ['view', 'add'],
            'houses' => ['view', 'add'],
            'families' => ['view', 'add'],
            'documents' => ['upload']
        ],

        'viewer' => [
            'dashboard' => ['view'],
            'residents' => ['view'],
            'houses' => ['view'],
            'families' => ['view']
        ],

        'resident' => [
            'dashboard' => ['view'],
            'profile' => ['view', 'edit'],
            'documents' => ['view', 'upload'],
            'id_cards' => ['view', 'request'],
            'requests' => ['view', 'create']
        ]
    ];

    // Check if user has permission
    public function hasPermission($role, $module, $action)
    {
        if (!isset($this->permissions[$role])) {
            return false;
        }

        if (!isset($this->permissions[$role][$module])) {
            return false;
        }

        return in_array($action, $this->permissions[$role][$module]);
    }

    // Get all permissions for a role
    public function getRolePermissions($role)
    {
        return $this->permissions[$role] ?? [];
    }

    // Check if user can access a page
    public function canAccess($role, $page)
    {
        $pagePermissions = [
            'dashboard' => ['view'],
            'resident_add' => ['add'],
            'resident_edit' => ['edit'],
            'resident_delete' => ['delete'],
            'resident_view' => ['view'],
            'house_manage' => ['manage'],
            'family_manage' => ['manage'],
            'user_manage' => ['manage'],
            'settings' => ['edit']
        ];

        $page = str_replace('.php', '', $page);

        if (isset($pagePermissions[$page])) {
            foreach ($pagePermissions[$page] as $requiredAction) {
                $module = explode('_', $page)[0];
                if ($this->hasPermission($role, $module, $requiredAction)) {
                    return true;
                }
            }
            return false;
        }

        return true;
    }
}

$permissions = new Permissions();
