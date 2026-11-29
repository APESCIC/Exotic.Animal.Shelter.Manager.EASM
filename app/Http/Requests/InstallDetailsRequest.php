<?php

namespace App\Http\Requests;

use App\Auth\Oidc\OidcDiscovery;
use App\Install\CloudronDatabase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class InstallDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $oidcOn = $this->boolean('oidc_enabled');

        $rules = [
            'organisation' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'oidc_enabled' => ['sometimes', 'boolean'],
            'oidc_discovery_url' => [$oidcOn ? 'required' : 'nullable', 'string', 'max:500'],
            'oidc_client_id' => [$oidcOn ? 'required' : 'nullable', 'string', 'max:255'],
            'oidc_client_secret' => [$oidcOn ? 'required' : 'nullable', 'string', 'max:255'],
            'admin_name' => [$oidcOn ? 'nullable' : 'required', 'string', 'max:255'],
            'admin_email' => [$oidcOn ? 'nullable' : 'required', 'email', 'max:255'],
            'admin_password' => $oidcOn
                ? ['nullable', 'string']
                : ['required', 'string', 'confirmed', Password::min(8)],
            'oidc_admin_email' => ['nullable', 'email', 'max:255'],
            'oidc_admin_sub' => ['nullable', 'string', 'max:255'],
            'oidc_admin_group' => ['nullable', 'string', 'max:255'],
        ];

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->boolean('oidc_enabled')) {
                return;
            }

            if (! app(CloudronDatabase::class)->available() && ! app()->runningUnitTests()) {
                $validator->errors()->add('oidc_enabled', 'Cloudron OIDC is only offered when Cloudron provides the database.');

                return;
            }

            if (blank($this->input('oidc_admin_email')) && blank($this->input('oidc_admin_sub')) && blank($this->input('oidc_admin_group'))) {
                $validator->errors()->add('oidc_admin_email', 'Enter the first admin email, Cloudron subject, or group.');
            }

            try {
                app(OidcDiscovery::class)->fetch((string) $this->input('oidc_discovery_url'));
            } catch (\Throwable $e) {
                $validator->errors()->add('oidc_discovery_url', $e->getMessage());
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'oidc_enabled' => $this->boolean('oidc_enabled'),
        ]);
    }
}
