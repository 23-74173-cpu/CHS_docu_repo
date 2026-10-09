<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteContent;
use Illuminate\Foundation\Http\FormRequest;

class UpdateContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', SiteContent::class);
    }

    public function rules(): array
    {
        return [
            'council.shortName' => ['required', 'string', 'max:60'],
            'council.welcome' => ['required', 'string', 'max:255'],
            'council.title' => ['required', 'string', 'max:120'],
            'council.tagline' => ['required', 'string', 'max:120'],
            'council.email' => ['required', 'string', 'email', 'max:255'],
            'council.address' => ['required', 'string', 'max:255'],
            'leaders' => ['required', 'array', 'min:1', 'max:12'],
            'leaders.*.role' => ['required', 'string', 'max:120'],
            'leaders.*.name' => ['required', 'string', 'max:120'],
            'footer.note' => ['required', 'string', 'max:255'],
            'navigation' => ['required', 'array', 'min:1', 'max:12'],
            'navigation.*.label' => ['required', 'string', 'max:60'],
            'navigation.*.href' => ['required', 'string', 'max:255'],
        ];
    }
}
