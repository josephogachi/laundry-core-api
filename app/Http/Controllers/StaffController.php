<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    // List Staff
    public function index(Request $request)
    {
        $user = $request->user();

        $query = User::with('branch')->latest();

        if ($user->isSuperAdmin()) {
            // Super Admin sees everyone (except themselves if you want to hide developer account, but good to see all)
            $query->where('role', '!=', 'customer');
        } else {
            // Branch Owner sees ONLY their branch staff
            $query->where('branch_id', $user->branch_id)
                  ->where('role', '!=', 'customer');
        }

        return response()->json($query->get());
    }

    // Create Staff
    // Create Staff
    public function store(Request $request)
    {
        $currentUser = $request->user();

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:50',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,frontdesk,staff', // Added new roles
        ];

        if ($currentUser->isSuperAdmin()) {
            $rules['branch_id'] = 'required|exists:branches,id';
        }

        $validated = $request->validate($rules);

        // Security: Prevent a normal Branch Admin from creating another Admin
        if ($currentUser->isAdmin()) {
            $validated['branch_id'] = $currentUser->branch_id;
            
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
    // Update Staff
    public function update(Request $request, $id)
    {
        $currentUser = $request->user();
        $staff = User::findOrFail($id);

        // Security Check: Can this user edit this staff member?
        if ($currentUser->isAdmin() && $staff->branch_id !== $currentUser->branch_id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:6',
        ]);

        $staff->name = $request->name;
        $staff->email = $request->email;
        $staff->phone = $request->phone;
        
        if ($request->filled('password')) {
            $staff->password = Hash::make($request->password);
        }

        $staff->save();

        return response()->json(['message' => 'Staff member updated successfully']);
    }

    // Delete Staff
    public function destroy(Request $request, $id)
    {
        $currentUser = $request->user();
        $targetUser = User::findOrFail($id);

        if ($targetUser->isSuperAdmin()) {
            return response()->json(['message' => 'System Controller cannot be deleted.'], 403);
        }

        if ($currentUser->isAdmin() && $targetUser->branch_id !== $currentUser->branch_id) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        // Prevent owners from deleting themselves via this endpoint (they should be deactivated via Branch suspension)
        if ($targetUser->id === $currentUser->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }

        $targetUser->delete();

        return response()->json(['message' => 'Staff member removed successfully.']);
    }
}