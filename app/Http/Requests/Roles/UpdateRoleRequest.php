<?php

declare(strict_types=1);

namespace App\Http\Requests\Roles;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Update Role Request
 *
 * Handles validation for updating existing roles.
 * Validates role fields with unique constraints (ignoring current role)
 * and prevents updating system roles.
 *
 * @package App\Http\Requests\Roles
 */
class UpdateRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Uses the RolePolicy to check if the authenticated user
     * has permission to update the specified role.
     *
     * @return bool True if authorized, false otherwise
     */
    public function authorize(): bool
    {
        $role = $this->route('role');

        if (!$role instanceof Role) {
            return false;
        }

        // Prevent updating system roles
        if ($role->is_system_role) {
            return false;
        }

        return $this->user()?->can('update', $role) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $roleId = $this->route('role')?->id;

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('roles', 'name')->ignore($roleId),
            ],
            'description' => [
                'nullable',
                'string',
                'max:500',
            ],
            'level' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
            'permissions' => [
                'sometimes',
                'array',
            ],
            'permissions.*' => [
                'integer',
                'exists:permissions,id',
            ],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Role name is required.',
            'name.min' => 'Role name must be at least 2 characters.',
            'name.max' => 'Role name cannot exceed 100 characters.',
            'name.unique' => 'A role with this name already exists.',
            'description.max' => 'Description cannot exceed 500 characters.',
            'level.integer' => 'Level must be a valid number.',
            'level.min' => 'Level must be at least 1.',
            'level.max' => 'Level cannot exceed 100.',
            'permissions.array' => 'Permissions must be an array.',
            'permissions.*.integer' => 'Each permission must be a valid permission ID.',
            'permissions.*.exists' => 'One or more selected permissions do not exist.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'role name',
            'description' => 'description',
            'level' => 'role level',
            'permissions' => 'permissions',
        ];
    }

    /**
     * Handle a failed authorization attempt.
     *
     * @return void
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    protected function failedAuthorization(): void
    {
        $role = $this->route('role');

        if ($role instanceof Role && $role->is_system_role) {
            throw new \Illuminate\Auth\Access\AuthorizationException(
                'System roles cannot be updated.'
            );
        }

        throw new \Illuminate\Auth\Access\AuthorizationException(
            'You do not have permission to update this role.'
        );
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param \Illuminate\Contracts\Validation\Validator $validator
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        throw new ValidationException($validator, response()->json([
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }

    /**
     * Prepare the data for validation.
     *
     * Sanitizes input data before validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge([
                'name' => trim($this->input('name')),
            ]);
        }
    }
}
