<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Public;

use App\Http\Requests\V1\BaseFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

class PublicProjectHoursRequest extends BaseFormRequest
{
    public const int DEFAULT_LIMIT = 50;

    /**
     * @return array<string, array<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            // Start of the period (inclusive, UTC)
            'start' => [
                'required',
                'date_format:Y-m-d\TH:i:s\Z',
            ],
            // End of the period (inclusive, UTC)
            'end' => [
                'required',
                'date_format:Y-m-d\TH:i:s\Z',
                'after:start',
            ],
            // Number of entries per page
            'limit' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
            // Number of entries to skip
            'offset' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ];
    }

    public function getStart(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d\TH:i:s\Z', $this->input('start'), 'UTC');
    }

    public function getEnd(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d\TH:i:s\Z', $this->input('end'), 'UTC');
    }

    public function getLimit(): int
    {
        return $this->has('limit') ? (int) $this->input('limit') : self::DEFAULT_LIMIT;
    }

    public function getOffset(): int
    {
        return $this->has('offset') ? (int) $this->input('offset') : 0;
    }
}
