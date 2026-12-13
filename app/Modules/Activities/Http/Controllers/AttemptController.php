<?php

declare(strict_types=1);

namespace App\Modules\Activities\Http\Controllers;

use App\Modules\Activities\Actions\RecordAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Receives a finished (or abandoned) play-through from the player. Idempotent by `client_uuid`. */
final class AttemptController
{
    public function __invoke(Request $request, RecordAttempt $action): JsonResponse
    {
        $result = $action->handle($request->user(), $request->json()->all());

        return response()->json(['ok' => true], $result['created'] ? 201 : 200);
    }
}
