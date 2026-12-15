<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    private function protectManager(Staff $staff): void
    {
        abort_if(
            $staff->email === 'photolinemanager@gmail.com',
            403,
            'This account is protected.'
        );
    }

    public function index()
    {
        $staff = Staff::where(
            'email',
            '!=',
            'photolinemanager@gmail.com'
        )->latest()->paginate(10)->withQueryString();

        return view('branch-manager.users.index', compact('staff'));
    }

    public function create()
    {
        return view('branch-manager.users.create');
    }

    public function store(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::notIn(['photolinemanager@gmail.com']), 'unique:staff,email'],
            'contact_number' => ['required', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated) {
            $staff = Staff::create($validated + [
                'staff_id' => 'TMP-' . strtoupper(bin2hex(random_bytes(4))),
            ]);
            $staff->update([
                'staff_id' => 'STF-' . str_pad((string) $staff->id, 6, '0', STR_PAD_LEFT),
            ]);
        });

        return redirect()
            ->route('branch-manager.users.index')
            ->with('success', 'Staff account created successfully.');
    }

    public function show(Staff $staff)
    {
        $this->protectManager($staff);

        return view('branch-manager.users.show', compact('staff'));
    }

    public function edit(Staff $staff)
    {
        $this->protectManager($staff);

        return view('branch-manager.users.edit', compact('staff'));
    }

    public function update(Request $request, Staff $staff)
    {
        $this->protectManager($staff);

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::notIn(['photolinemanager@gmail.com']),
                Rule::unique('staff', 'email')->ignore($staff->id),
            ],
            'contact_number' => ['required', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $staff->update($validated);

        return redirect()
            ->route('branch-manager.users.index')
            ->with('success', 'Staff account updated successfully.');
    }

    public function destroy(Staff $staff)
    {
        $this->protectManager($staff);

        $staff->delete();

        return redirect()
            ->route('branch-manager.users.index')
            ->with('success', 'Staff account deleted successfully.');
    }
}
