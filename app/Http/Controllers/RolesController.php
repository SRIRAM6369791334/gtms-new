<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesController extends Controller
{
    private const HIDDEN_MODULES = ['unit', 'product', 'category'];

    // No separate application deletion, management or category-view actions exist
    // for these keys. Preserve legacy assignments without offering inactive switches.
    private const INACTIVE_PERMISSIONS = [
        'application.delete', 'mining.delete', 'environment.delete',
        'environment.b1.view', 'environment.b2.view',
        'ec_certificate.delete', 'ec_certificate.manage',
        'ec_compliance.delete', 'ec_compliance.manage',
        'ppt.delete', 'ppt.manage', 'dgps.delete', 'dgps.manage',
        'drone.delete', 'drone.manage',
    ];

    private static function isHiddenPermission(string $name): bool
    {
        return in_array(explode('.', $name, 2)[0], self::HIDDEN_MODULES, true)
            || in_array($name, self::INACTIVE_PERMISSIONS, true);
    }

    private static function editablePermissions(array $names): array
    {
        return array_values(array_filter($names, fn ($name) => !self::isHiddenPermission($name)));
    }

    private static function visiblePermissionsFor(\App\Models\User $user): \Illuminate\Support\Collection
    {
        $permissions = $user->hasRole(['Admin', 'Super Admin'])
            ? Permission::where('guard_name', 'web')->get()
            : $user->getAllPermissions()->where('guard_name', 'web');

        return $permissions->reject(fn ($permission) => self::isHiddenPermission($permission->name))
            ->sortBy('name')->values();
    }

    public function index()
    {
        $currentUser = auth()->user();
        $isSuperAdmin = $currentUser && ($currentUser->hasRole('Super Admin') || $currentUser->hasRole('Admin'));

        if ($isSuperAdmin) {
            $roles = Role::with('permissions')->withCount('users')->orderBy('id', 'asc')->get();
        } else {
            // Non-superadmin: ONLY see roles created by this user!
            $roles = Role::with('permissions')
                ->withCount('users')
                ->where('created_by', $currentUser ? $currentUser->id : 0)
                ->orderBy('id', 'asc')
                ->get();
        }

        // Group permissions by prefix/module (e.g. 'users.create' => 'users')
        $modules = [
            'dashboard' => 'Dashboard',
            'branch' => 'Department / Branch',
            'roles' => 'Roles & Permissions',
            'users' => 'Users Management',
            'customer' => 'Customer Management',
            'application' => 'Lease Applications',
            'mining' => 'Mining Plan',
            'environment' => 'Environment Clearance',
            'ec_certificate' => 'EC Certificate',
            'ec_compliance' => 'EC Compliance',
            'ppt' => 'PPT Department',
            'dgps' => 'DGPS Survey',
            'drone' => 'Drone Survey',
            'account' => 'Accounts & Financials',
            'temp_bill' => 'Temp Bills (Temp PI / TI / Bill)',
            'receipt' => 'Receipts & Invoices',
            'notification' => 'Notifications',
            'nabet' => 'NABET Accreditation & Invoices',
        ];

        $catalog = self::visiblePermissionsFor($currentUser);
        $groupedPermissions = $catalog->groupBy(fn ($perm) => explode('.', $perm->name, 2)[0]);

        // Live KPI Metrics
        $totalRoles = $roles->count();
        $visiblePermissions = $catalog->pluck('name')->all();
        $totalPermissions = count($visiblePermissions);
        $systemRolesCount = $roles->filter(fn($r) => in_array($r->name, ['Admin', 'Super Admin']))->count();
        $customRolesCount = $totalRoles - $systemRolesCount;
        $totalAssignedUsers = $roles->sum('users_count');

        return view('pages.authentication.roles.index', compact(
            'roles', 
            'groupedPermissions', 
            'modules',
            'totalRoles',
            'totalPermissions',
            'visiblePermissions',
            'systemRolesCount',
            'customRolesCount',
            'totalAssignedUsers',
            'isSuperAdmin'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $currentUser = auth()->user();
        $isSuperAdmin = $currentUser && ($currentUser->hasRole('Super Admin') || $currentUser->hasRole('Admin'));

        if (!$isSuperAdmin) {
            // Reserved names safeguard
            if (in_array(strtolower(trim($request->name)), ['admin', 'super admin', 'superadmin'])) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Reserved role names cannot be created.',
                ], 403);
            }

            // Subsetting safeguard: cannot grant permissions you do not possess
            $userPerms = $currentUser ? $currentUser->getAllPermissions()->pluck('name')->toArray() : [];
            $requestedPerms = $request->permissions ?? [];
            $unauthorizedPerms = array_diff($requestedPerms, $userPerms);

            if (!empty($unauthorizedPerms)) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'You cannot grant permissions that you do not possess.',
                ], 403);
            }
        }

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web',
            'created_by' => auth()->id(),
        ]);

        if ($request->filled('permissions')) {
            $role->syncPermissions(self::editablePermissions($request->permissions));
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $role->load('permissions');

        return response()->json([
            'status' => 1,
            'message' => 'Role Added Successfully',
            'data' => $role
        ]);
    }

    public function getPermissions($id)
    {
        $currentUser = auth()->user();
        $isSuperAdmin = $currentUser && ($currentUser->hasRole('Super Admin') || $currentUser->hasRole('Admin'));

        $role = Role::with('permissions')->findOrFail($id);

        if (!$isSuperAdmin && in_array($role->name, ['Admin', 'Super Admin'])) {
            return response()->json([
                'status'  => 0,
                'message' => 'Access denied to system administrator role definitions.',
            ], 403);
        }

        if (!$isSuperAdmin && !empty($role->created_by) && $role->created_by != ($currentUser ? $currentUser->id : 0)) {
            return response()->json([
                'status'  => 0,
                'message' => 'Access denied to roles created by other administrators.',
            ], 403);
        }

        return response()->json([
            'status' => 1,
            'role' => $role->only(['id', 'name']),
            'permissions' => $role->permissions->pluck('name')
                ->intersect(self::visiblePermissionsFor($currentUser)->pluck('name'))->values()->all(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:roles,id',
            'name' => 'required|string|max:255|unique:roles,name,' . $request->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $currentUser = auth()->user();
        $isSuperAdmin = $currentUser && ($currentUser->hasRole('Super Admin') || $currentUser->hasRole('Admin'));

        $role = Role::findOrFail($request->id);

        // Safeguard Admin and Super Admin from unauthorized rename or total permission wipe
        if ($role->name === 'Admin' || $role->name === 'Super Admin') {
            if (!$isSuperAdmin) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'You do not have permission to modify an Administrator role.',
                ], 403);
            }

            if ($request->name !== $role->name) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Default Administrator role cannot be renamed.',
                ]);
            }

            // Ensure Admin retains full access
            $role->syncPermissions(Permission::all());
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
            $role->load('permissions');

            return response()->json([
                'status' => 1,
                'message' => 'Administrator role permissions preserved with full system access.',
                'data' => $role
            ]);
        }

        if (!$isSuperAdmin && !empty($role->created_by) && $role->created_by != ($currentUser ? $currentUser->id : 0)) {
            return response()->json([
                'status'  => 0,
                'message' => 'You do not have permission to modify roles created by other administrators.',
            ], 403);
        }

        if (!$isSuperAdmin) {
            if (in_array(strtolower(trim($request->name)), ['admin', 'super admin', 'superadmin']) && $request->name !== $role->name) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Reserved role names cannot be used.',
                ], 403);
            }

            // Subsetting safeguard: cannot grant permissions you do not possess
            $userPerms = $currentUser ? $currentUser->getAllPermissions()->pluck('name')->toArray() : [];
            $requestedPerms = $request->permissions ?? [];
            $unauthorizedPerms = array_diff($requestedPerms, $userPerms);

            if (!empty($unauthorizedPerms)) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'You cannot grant permissions that you do not possess.',
                ], 403);
            }
        }

        $role->name = $request->name;
        $role->save();

        // Keep every grant outside this editor's visible scope.
        $hidden = $role->permissions->pluck('name')->diff(self::visiblePermissionsFor($currentUser)->pluck('name'));
        $role->syncPermissions($hidden->merge(self::editablePermissions($request->permissions ?? []))->values()->all());

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $role->load('permissions');

        return response()->json([
            'status' => 1,
            'message' => 'Role Updated Successfully',
            'data' => $role
        ]);
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:roles,id',
        ]);

        $currentUser = auth()->user();
        $isSuperAdmin = $currentUser && ($currentUser->hasRole('Super Admin') || $currentUser->hasRole('Admin'));

        $role = Role::findOrFail($request->id);
        if ($role->name === 'Admin' || $role->name === 'Super Admin') {
            return response()->json([
                'status' => 0,
                'message' => 'Default Administrator role cannot be deleted.',
            ]);
        }

        if (!$isSuperAdmin && !empty($role->created_by) && $role->created_by != ($currentUser ? $currentUser->id : 0)) {
            return response()->json([
                'status'  => 0,
                'message' => 'You do not have permission to delete roles created by other administrators.',
            ], 403);
        }

        if (!$isSuperAdmin) {
            $userPerms = $currentUser ? $currentUser->getAllPermissions()->pluck('name')->toArray() : [];
            $rolePerms = $role->permissions->pluck('name')->toArray();
            if (!empty(array_diff($rolePerms, $userPerms))) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'You do not have permission to delete a role with higher privileges.',
                ], 403);
            }
        }

        // Check if any users are assigned to this role
        $assignedUsersCount = \App\Models\User::where('role_id', $role->id)
            ->orWhereHas('roles', fn($q) => $q->where('id', $role->id))
            ->count();

        if ($assignedUsersCount > 0) {
            return response()->json([
                'status' => 0,
                'message' => "Cannot delete role '{$role->name}' because {$assignedUsersCount} user(s) are currently assigned to it. Reassign or remove these users first.",
            ]);
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return response()->json([
            'status' => 1,
            'message' => 'Role Deleted Successfully',
            'data' => $role
        ]);
    }
}

