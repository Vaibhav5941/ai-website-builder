<?php

namespace App\Http\Requests;

use App\Core\SiteTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Ownership is enforced by route middleware.
    }

    protected function prepareForValidation(): void
    {
        $links = preg_split('/\R/', (string) $this->input('social_links_text')) ?: [];
        $this->merge(['social_links' => array_values(array_unique(array_filter(array_map('trim', $links))))]);
    }

    public function rules(): array
    {
        $url = ['nullable', 'string', 'max:500', 'url:http,https'];

        return [
            'name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(array_keys(SiteTheme::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9][0-9\s().-]{5,}$/'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:300'],
            'website_url' => $url,
            'google_listing_url' => $url,
            'social_links' => ['array', 'max:6'],
            'social_links.*' => ['string', 'max:500', 'url:http,https'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number.',
            'social_links.*.url' => 'Each social link must be a full web address starting with http:// or https://.',
        ];
    }

    /** @return array<string,mixed> every profile column, so cleared fields are really cleared */
    public function profileData(): array
    {
        $data = $this->validated();
        $keys = ['city', 'category', 'description', 'phone', 'email', 'address', 'website_url', 'google_listing_url', 'social_links'];

        return array_merge(array_fill_keys($keys, null), array_intersect_key($data, array_flip($keys)));
    }
}
