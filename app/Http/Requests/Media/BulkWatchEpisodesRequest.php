<?php

declare(strict_types=1);

namespace App\Http\Requests\Media;

use Illuminate\Foundation\Http\FormRequest;

final class BulkWatchEpisodesRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'episode_ids'    => ['required', 'array', 'min:1'],
            'episode_ids.*'  => ['integer', 'exists:tv_episodes,id'],
            'watched_at'     => ['nullable', 'date', 'before_or_equal:now'],
            'year_only'      => ['boolean'],
            'month_year_only' => ['boolean'],
        ];
    }
}
