<?php

declare(strict_types=1);

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Services\ReportData;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The report numbers as a CSV file. Same people, same counts-only rules as the page. */
final class ReportExportController
{
    public function __invoke(Request $request, string $scope, ReportData $reports, MembershipResolver $memberships, CurrentSchool $current, AuditLogger $audit): StreamedResponse
    {
        $user = $request->user();
        abort_if($user === null || ! in_array($scope, ['platform', 'school'], true), 404);

        if ($scope === 'platform') {
            abort_unless($user->isActive() && $user->isPlatformStaff(), 403);
            $rows = $reports->platformCsv($reports->platform());
        } else {
            $schoolId = $current->id();
            abort_unless($schoolId !== null && $memberships->canManage($user, $schoolId), 403);
            $rows = $reports->schoolCsv($reports->school($schoolId));
        }

        $audit->record('report.exported', actorUserId: $user->id, schoolId: $scope === 'school' ? $current->id() : null, actorRole: $scope === 'platform' ? 'platform' : 'school_admin', changes: ['scope' => $scope, 'rows' => count($rows) - 1]);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so spreadsheet programs read Kinyarwanda and French letters correctly
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::safe(...), $row));
            }
            fclose($out);
        }, 'akabago-report-'.$scope.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /** A cell that starts with = + - or @ would be run as a formula by a spreadsheet: neutralise it. */
    private static function safe(string|int $cell): string|int
    {
        return is_string($cell) && $cell !== '' && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$cell : $cell;
    }
}
