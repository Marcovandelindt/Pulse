<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Person;
use Illuminate\Http\JsonResponse;

final class ToggleFavoritePersonController extends Controller
{
    public function __invoke(Person $person): JsonResponse
    {
        $person->update(['is_favorite' => ! $person->is_favorite]);

        return response()->json(['is_favorite' => $person->is_favorite]);
    }
}
