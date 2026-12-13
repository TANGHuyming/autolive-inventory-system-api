<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function login(array $credentials): Employee
    {
        if (! Auth::attempt($credentials)) {
            throw new \Exception('Invalid credentials');
        }

        /** @var Employee $user */
        $user = Auth::user();

        return $user->load(['role']);
    }

    public function register(array $data): Employee
    {
        $createdEmployee = DB::transaction(function () use ($data) {
            $employee = Employee::create([
                'role_id' => 3, // Magic number but 3 is employee role id
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'telephone' => $data['telephone'],
            ]);

            Cache::tags(['employees'])->flush();

            return $employee;
        });

        return $createdEmployee->load(['employeeDocuments']);
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function currentEmployee(): Employee
    {
        /** @var Employee|null $employee */
        $employee = Auth::user();

        if (! $employee) {
            throw new \Exception('Unauthenticated');
        }

        return $employee->load(['role']);
    }
}
