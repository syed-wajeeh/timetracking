<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\ProjectShareLink;

use App\Http\Requests\V1\BaseFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

class ProjectShareLinkStoreRequest extends BaseFormRequest
{
    /**
     * @return array<string, array<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            // Optional label, e.g. who the link was shared with
            'name' => [
                'nullable',
                'string',
                'max:255',
            ],
            // Date until the link works (optional, never expires if not set)
            'public_until' => [
                'nullable',
                'date_format:Y-m-d\TH:i:s\Z',
                'after:now',
            ],
        ];
    }

    public function getPublicUntil(): ?Carbon
    {
        $publicUntil = $this->input('public_until');

        return $publicUntil === null ? null : Carbon::createFromFormat('Y-m-d\TH:i:s\Z', $publicUntil, 'UTC');
    }
}
