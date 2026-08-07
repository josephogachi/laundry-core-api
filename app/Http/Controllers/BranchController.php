<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class BranchController extends Controller
{
    // List all branches with their owners
    public function index()
    {
        // Load the branch along with the user who has the 'admin' role (the owner)
        $branches = Branch::with(['users' => function($query) {
            $query->where('role', 'admin');
        }])->withCount('users')->latest()->get();
        
        return response()->json($branches);
    }

    // Create a Branch AND its Owner simultaneously
    public function store(Request $request)
    {
        $request->validate([
            // Branch Details
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:branches',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'tax_number' => 'nullable|string|max:100',
            
            // Owner Details
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|unique:users,email',
            'owner_phone' => 'required|string|max:50',
            'owner_password' => 'required|min:6',
        ]);

        try {
            DB::beginTransaction();

            // 1. Create the Branch
            $branch = Branch::create($request->only([
                'name', 'code', 'phone', 'email', 'address', 'tax_number'
            ]));

            // 2. Create the Branch Owner (Admin)
            User::create([
                'name' => $request->owner_name,
                'email' => $request->owner_email,
                'phone' => $request->owner_phone,
                'password' => Hash::make($request->owner_password),
                'role' => 'admin',
                'branch_id' => $branch->id,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Branch and Owner created successfully',
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create branch. ' . $e->getMessage()], 500);
        }
    }

    // Update Branch and optionally reset Owner credentials
    public function update(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:branches,code,' . $id,
            'is_active' => 'boolean',
            // Owner updates
            'owner_password' => 'nullable|min:6',
            'owner_email' => 'nullable|email'
        ]);

        try {
            DB::beginTransaction();

            // 1. Update Branch Data
            $branch->update($request->only([
                'name', 'code', 'phone', 'email', 'address', 'tax_number', 'is_active'
            ]));

            // 2. Update Owner Data if requested
            $owner = User::where('branch_id', $branch->id)->where('role', 'admin')->first();
            
            if ($owner) {
                if ($request->filled('owner_email')) {
                    // Check if new email is already taken by someone else
                    $emailExists = User::where('email', $request->owner_email)->where('id', '!=', $owner->id)->exists();
                    if ($emailExists) throw ValidationException::withMessages(['owner_email' => 'This email is already in use.']);
                    $owner->email = $request->owner_email;
                }
                
                if ($request->filled('owner_password')) {
                    $owner->password = Hash::make($request->owner_password);
                }
                $owner->save();
            }

            DB::commit();
            return response()->json(['message' => 'Branch updated successfully']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update branch. ' . $e->getMessage()], 500);
        }
    }

    // Soft Delete / Hard Deactivate
    public function destroy($id)
    {
        $branch = Branch::findOrFail($id);
        $branch->is_active = false; // Ensure it gets deactivated
        $branch->save();
        $branch->delete(); // Soft delete hides it completely

        return response()->json(['message' => 'Branch deleted successfully']);
    }
}