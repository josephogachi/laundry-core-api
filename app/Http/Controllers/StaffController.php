<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    // ==========================================
    // 1. LIST STAFF
    // ==========================================
    public function index(Request $request)
    {
        $user = $request->user();

        $query = User::with('branch')->latest();

        if ($user->isSuperAdmin()) {
            // System Developer sees everyone (except customers)
            $query->where('role', '!=', 'customer');
        } else {
            // Store Owner (Admin) sees ONLY their branch staff
            $query->where('branch_id', $user->branch_id)
                  ->where('role', '!=', 'customer');
        }

        return response()->json($query->get());
    }

    // ==========================================
    // 2. CREATE STAFF
    // ==========================================
    public function store(Request $request)
    {
        $currentUser = $request->user();

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:50',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,frontdesk,staff', 
        ];

        // Only the Super Admin is required to pass a branch_id (Admin defaults to their own)
        if ($currentUser->isSuperAdmin()) {
            $rules['branch_id'] = 'required|exists:branches,id';
        }

        $validated = $request->validate($rules);

        // Security: Store Owner (Admin) scoping
        if ($currentUser->isAdmin()) {
            $validated['branch_id'] = $currentUser->branch_id;
            
            // Prevent Store Owner from creating another Admin
            if (!in_array($validated['role'], ['frontdesk', 'staff'])) {
                $validated['role'] = 'staff'; // Fallback to basic staff if they try to hack it
            }
        }

        $validated['password'] = Hash::make($validated['password']);
        $newStaff = User::create($validated);

        return response()->json([
            'message' => 'Staff member added successfully',
            'staff' => $newStaff->load('branch')
        ], 201);
    }

    // ==========================================
    // 3. UPDATE STAFF
    // ==========================================
    public function update(Request $request, $id)
    {
        $currentUser = $request->user();
        $staff = User::findOrFail($id);

        // Security Check 1: Can this user edit this staff member's branch?
        if ($currentUser->isAdmin() && $staff->branch_id !== $currentUser->branch_id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        // Security Check 2: Prevent Store Owner from editing the Super Admin
        if ($staff->isSuperAdmin() && !$currentUser->isSuperAdmin()) {
            return response()->json(['message' => 'You cannot modify the System Controller.'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:6',
            'role' => 'required|in:admin,frontdesk,staff', // ✅ Added Role Validation here
        ]);

        $newRole = $request->role;

        // Security Check 3: Role Management rules
        if ($currentUser->isAdmin()) {
            // Prevent Admin from upgrading staff to Admin
            if (!in_array($newRole, ['frontdesk', 'staff'])) {
                $newRole = 'staff'; 
            }
            // Prevent Admin from downgrading their own account by accident
            if ($staff->id === $currentUser->id) {
                $newRole = 'admin';
            }
        }

        $staff->name = $request->name;
        $staff->email = $request->email;
        $staff->phone = $request->phone;
        $staff->role = $newRole; // ✅ Save the new role
        
        if ($request->filled('password')) {
            $staff->password = Hash::make($request->password);
        }

        $staff->save();

        return response()->json(['message' => 'Staff profile updated successfully']);
    }

    // ==========================================
    // 4. DELETE STAFF
    // ==========================================
    public function destroy(Request $request, $id)
    {
        $currentUser = $request->user();
        $targetUser = User::findOrFail($id);

        // Protect Super Admin (Developer) from being deleted by anyone
        if ($targetUser->isSuperAdmin()) {
            return response()->json(['message' => 'System Controller cannot be deleted.'], 403);
        }

        // Prevent cross-branch deletion
        if ($currentUser->isAdmin() && $targetUser->branch_id !== $currentUser->branch_id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        // Prevent self-deletion
        if ($targetUser->id === $currentUser->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }

        $targetUser->delete();

        return response()->json(['message' => 'Staff member removed successfully.']);
    }
}