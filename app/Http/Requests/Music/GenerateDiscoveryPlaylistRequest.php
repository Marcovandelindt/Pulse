<?php

declare(strict_types=1);

namespace App\Http\Requests\Music;

use Illuminate\Foundation\Http\FormRequest;

final class GenerateDiscoveryPlaylistRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'playlist_name' => ['required', 'string', 'max:100'],
            'track_limit' => ['required', 'integer', 'between:10,100'],
        ];
    }
}
