<?php

namespace App\Http\Requests;

class SaveStaffUserRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'users';
    }

    public function rules(): array
    {
        return [
            'id' => 'nullable|integer|exists:users,id',
            'username' => 'required|string|max:50',
            'full_name' => 'required|string|max:100',
            'email' => 'nullable|email|max:100',
            'accounting_role' => 'required|in:super_admin,accountant,employee,viewer',
            'password' => 'nullable|string|min:12|max:255',
        ];
    }
}
