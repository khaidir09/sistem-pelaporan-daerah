<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\Agency;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RoleController extends Controller
{
    public function AllPermission()
    {
        $permissions = Permission::all();
        return view('admin.backend.pages.permission.all_permission', compact('permissions'));
    }
    // End Method 

    public function AddPermission()
    {
        return view('admin.backend.pages.permission.add_permission');
    }
    // End Method 

    public function StorePermission(Request $request)
    {

        Permission::create([
            'name' => $request->name,
            'group_name' => $request->group_name,
        ]);

        $notification = array(
            'message' => 'Permission Inserted Successfully',
            'alert-type' => 'success'
        );
        return redirect()->route('all.permission')->with($notification);
    }
    // End Method 

    public function EditPermission($id)
    {
        $permissions = Permission::find($id);
        return view('admin.backend.pages.permission.edit_permission', compact('permissions'));
    }
    // End Method 

    public function UpdatePermission(Request $request)
    {
        $per_id = $request->id;

        Permission::find($per_id)->update([
            'name' => $request->name,
            'group_name' => $request->group_name,
        ]);

        $notification = array(
            'message' => 'Permission Updated Successfully',
            'alert-type' => 'success'
        );
        return redirect()->route('all.permission')->with($notification);
    }
    // End Method 

    public function DeletePermission($id)
    {
        Permission::find($id)->delete();

        $notification = array(
            'message' => 'Permission Deleted Successfully',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
    // End Method 


    public function AllRoles()
    {
        $roles = Role::all();
        return view('admin.backend.pages.role.all_role', compact('roles'));
    }
    // End Method 

    public function AddRoles()
    {
        return view('admin.backend.pages.role.add_role');
    }
    // End Method 

    public function StoreRoles(Request $request)
    {

        Role::create([
            'name' => $request->name,
        ]);

        $notification = array(
            'message' => 'Role Inserted Successfully',
            'alert-type' => 'success'
        );
        return redirect()->route('all.roles')->with($notification);
    }
    // End Method 


    public function EditRoles($id)
    {
        $roles = Role::find($id);
        return view('admin.backend.pages.role.edit_role', compact('roles'));
    }
    // End Method 

    public function UpdateRoles(Request $request)
    {
        $role_id = $request->id;

        Role::find($role_id)->update([
            'name' => $request->name,
        ]);

        $notification = array(
            'message' => 'Role Updated Successfully',
            'alert-type' => 'success'
        );
        return redirect()->route('all.roles')->with($notification);
    }
    // End Method 

    public function DeleteRoles($id)
    {
        Role::find($id)->delete();

        $notification = array(
            'message' => 'Role Deleted Successfully',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
    // End Method

    ///////////////// Add Role Permission All Methods /////////

    public function AddRolesPermission()
    {
        $roles = Role::all();
        $permissions = Permission::all();
        $permission_groups = User::getpermissionGroups();
        return view('admin.backend.pages.rolesetup.add_roles_permission', compact('roles', 'permissions', 'permission_groups'));
    }
    // End Method

    public function RolePermissionStore(Request $request)
    {

        $data = array();
        $permissions = $request->permission;

        foreach ($permissions as $key => $item) {
            $data['role_id'] = $request->role_id;
            $data['permission_id'] = $item;

            DB::table('role_has_permissions')->insert($data);
        } // End Foreach



        $notification = array(
            'message' => 'Role Permission Added Successfully',
            'alert-type' => 'success'
        );
        return redirect()->route('all.roles.permission')->with($notification);
    }
    // End Method

    public function AllRolesPermission()
    {
        $roles = Role::all();
        return view('admin.backend.pages.rolesetup.all_roles_permission', compact('roles'));
    }
    // End Method

    public function AdminEditRoles($id)
    {
        $role = Role::find($id);
        $permissions = Permission::all();
        $permission_groups = User::getpermissionGroups();
        return view('admin.backend.pages.rolesetup.edit_roles_permission', compact('role', 'permissions', 'permission_groups'));
    }
    // End Method

    public function AdminRolesUpdate(Request $request, $id)
    {
        $role = Role::find($id);
        $permissions = $request->permission;

        if (!empty($permissions)) {
            $permissionNames = Permission::whereIn('id', $permissions)->pluck('name')->toArray();
            $role->syncPermissions($permissionNames);
        } else {
            $role->syncPermissions([]);
        }

        $notification = array(
            'message' => 'Role Permission Updated Successfully',
            'alert-type' => 'success'
        );
        return redirect()->route('all.roles.permission')->with($notification);
    }
    // End Method

    public function AdminDeleteRoles($id)
    {

        $role = Role::find($id);
        if (!is_null($role)) {
            $role->delete();
        }

        $notification = array(
            'message' => 'Role Permission Deleted Successfully',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
    // End Method

    ////////////// Admin User All Method ////////////

    public function AllAdmin()
    {
        $alladmin = User::where('role', 'user')->latest()->get();
        return view('admin.backend.pages.admin.all_admin', compact('alladmin'));
    }
    // End Method

    public function AddAdmin()
    {
        $roles = Role::all();
        $agencies = Agency::orderBy('name')->get();
        return view('admin.backend.pages.admin.add_admin', compact('roles', 'agencies'));
    }
    // End Method

    public function StoreAdmin(Request $request)
    {
        $selectedRole = $request->roles ? Role::where('id', $request->roles)->where('guard_name', 'web')->first() : null;
        $isUserRole = $selectedRole && $selectedRole->name === 'User';

        $rules = [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ];
        if ($isUserRole) {
            $rules['agency_id'] = 'required|exists:agencies,id';
        }
        $request->validate($rules);

        $user = new User();
        $user->name = $request->name;
        $user->username = $request->username;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->agency_id = $isUserRole ? $request->agency_id : null;
        $user->save();

        if ($selectedRole) {
            $user->assignRole($selectedRole->name);
        }

        $notification = array(
            'message' => 'Pengguna baru berhasil ditambahkan',
            'alert-type' => 'success'
        );
        return redirect()->route('all.admin')->with($notification);
    }
    // End Method

    public function EditAdmin($id)
    {
        $admin = User::find($id);
        $roles = Role::all();
        $agencies = Agency::orderBy('name')->get();
        return view('admin.backend.pages.admin.edit_admin', compact('admin', 'roles', 'agencies'));
    }
    // End Method

    public function UpdateAdmin(Request $request, $id)
    {
        $selectedRole = $request->roles ? Role::where('id', $request->roles)->where('guard_name', 'web')->first() : null;
        $isUserRole = $selectedRole && $selectedRole->name === 'User';

        $rules = [
            'username' => 'required|string|max:255|unique:users,username,' . $id,
            'email' => 'required|string|email|max:255|unique:users,email,' . $id,
        ];
        if ($isUserRole) {
            $rules['agency_id'] = 'required|exists:agencies,id';
        }
        $request->validate($rules);

        $user = User::find($id);
        $user->name = $request->name;
        $user->username = $request->username;
        $user->email = $request->email;
        $user->role = 'user';
        $user->agency_id = $isUserRole ? $request->agency_id : null;
        $user->save();

        $user->roles()->detach();

        if ($selectedRole) {
            $user->assignRole($selectedRole->name);
        }

        $notification = array(
            'message' => 'Pengguna berhasil diperbarui',
            'alert-type' => 'success'
        );
        return redirect()->route('all.admin')->with($notification);
    }
    // End Method

    public function DeleteAdmin($id)
    {

        $admin = User::find($id);
        if (!is_null($admin)) {
            $admin->delete();
        }

        $notification = array(
            'message' => ' Admin Deleted Successfully',
            'alert-type' => 'success'
        );
        return redirect()->back()->with($notification);
    }
    // End Method




}
