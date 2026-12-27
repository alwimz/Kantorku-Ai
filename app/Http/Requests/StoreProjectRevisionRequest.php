<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'revision_mode' => ['nullable', 'string', Rule::in(['auto', 'manual'])],
            'target_employee_slug' => ['nullable', 'string', Rule::in([
                'auto',
                'pm',
                'uiux',
                'backend',
                'mobile',
                'qa',
                'security',
                'ugc_strategist',
                'ugc_script',
                'ugc_producer',
                'ugc_reviewer',
                'ugc_qc',
            ])],
            'target_employee_slugs' => ['nullable', 'array', 'max:6'],
            'target_employee_slugs.*' => ['string', Rule::in([
                'pm',
                'uiux',
                'backend',
                'mobile',
                'qa',
                'security',
                'ugc_strategist',
                'ugc_script',
                'ugc_producer',
                'ugc_reviewer',
                'ugc_qc',
            ])],
            'include_qa_check' => ['nullable', 'boolean'],
            'instructions' => ['required', 'string', 'min:5', 'max:8000'],
            'attachments' => ['nullable', 'array', 'max:25'],
            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,jpg,jpeg,png,webp',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instructions.required' => 'Catatan revisi klien wajib diisi.',
            'attachments.max' => 'Maksimal 25 file lampiran per revisi.',
            'attachments.*.mimes' => 'Lampiran revisi harus berupa PDF, Word (.doc/.docx), atau gambar (.jpg/.jpeg/.png/.webp).',
            'attachments.*.max' => 'Ukuran setiap file maksimal 10 MB.',
        ];
    }
}
