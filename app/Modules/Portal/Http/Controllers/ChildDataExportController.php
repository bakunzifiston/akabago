<?php

declare(strict_types=1);

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Services\ChildDataExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A guardian downloads everything held about their child. Needs a recent password confirmation; never cached. */
final class ChildDataExportController
{
    public function __invoke(Request $request, ChildDataExport $export, string $learnerId): JsonResponse
    {
        $data = $export->build($request->user(), $learnerId);

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="akabago-child-data-'.now()->format('Y-m-d').'.json"',
            'Cache-Control' => 'private, no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
