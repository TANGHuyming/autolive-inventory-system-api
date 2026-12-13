<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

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
                'role_id' => $data['role_id'] ?? 3,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'telephone' => $data['telephone'],
            ]);

            if (! empty($data['avatar'])) {
                $avatarPath = Storage::disk('public')->putFile('avatars', $data['avatar']);
                EmployeeDocument::create(
                    [
                        'employee_id' => $employee->id,
                        'file_original_name' => $data['avatar']->getClientOriginalName(),
                        'file_mime_type' => $data['avatar']->getMimeType(),
                        'file_path' => $avatarPath,
                        'file_size' => $data['avatar']->getSize(),
                        'document_type' => 'avatar',
                        'status' => 'pending',
                    ]
                );
            }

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
