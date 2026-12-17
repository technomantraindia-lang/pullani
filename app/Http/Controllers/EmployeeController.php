<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureAdmin($request);

        $employees = User::whereRaw("LOWER(COALESCE(role, 'admin')) != 'admin'")
            ->orderBy('name')
            ->get();

        return view('employees.index', compact('employees'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'designation' => ['nullable', 'string', 'max:100'],
        ]);

        $data['role'] = 'employee';
        $employee = User::create($data);

        return redirect()->route('employees.index')
            ->with('success', "Employee account created for {$employee->name} ({$employee->email}).");
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->ensureAdmin($request);

        if ($employee->isAdmin()) {
            return redirect()->route('employees.index')
                ->with('error', 'Admin accounts cannot be modified from Employee Accounts.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'password' => ['nullable', 'string', 'min:4', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'designation' => ['nullable', 'string', 'max:100'],
        ]);

        $data['role'] = 'employee';
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $employee->update($data);

        return redirect()->route('employees.index')
            ->with('success', "Employee account updated for {$employee->name}.");
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        $this->ensureAdmin($request);

        if ($employee->id === $request->user()->id || $employee->isAdmin()) {
            return redirect()->route('employees.index')
                ->with('error', 'Admin accounts cannot be deleted.');
        }

        $name = $employee->name;
        $employee->delete();

        return redirect()->route('employees.index')
            ->with('success', "Employee account for {$name} deleted.");
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Only administrators can manage employee accounts.');
    }
}
