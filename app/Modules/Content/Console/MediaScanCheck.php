<?php

declare(strict_types=1);

namespace App\Modules\Content\Console;

use App\Modules\Content\Services\ClamAvMediaScanner;
use App\Modules\Content\Services\MediaScanner;
use App\Modules\Content\Services\MediaScanUnavailable;
use Illuminate\Console\Command;

/**
 * Proves the antivirus works: sends a harmless clean string (must be OK) and the industry-standard EICAR test
 * string (a harmless file every antivirus must flag). Run it after configuring ClamAV and after every update.
 */
final class MediaScanCheck extends Command
{
    private const EICAR = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';

    protected $signature = 'akabago:media-scan-check';

    protected $description = 'Verify the antivirus used for uploads detects the EICAR test file and passes a clean one';

    public function handle(MediaScanner $scanner): int
    {
        if (! $scanner instanceof ClamAvMediaScanner) {
            $this->error('ClamAV is not the active scanner (MEDIA_SCANNER='.config('akabago.media.scanner').'). Uploads are '.(config('akabago.media.require_antivirus') ? 'REFUSED' : 'only structurally checked').'.');

            return self::FAILURE;
        }

        try {
            $clean = $scanner->scan('AkabaGO scan check: this text is harmless.');
            $eicar = $scanner->scan(self::EICAR);
        } catch (MediaScanUnavailable $e) {
            $this->error('Could not reach the antivirus: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->line("Clean sample: {$clean}");
        $this->line("EICAR sample: {$eicar}");

        if (! str_ends_with($clean, 'OK') || ! str_ends_with($eicar, 'FOUND')) {
            $this->error('The antivirus did not behave as expected. Do not accept uploads until this is fixed.');

            return self::FAILURE;
        }

        $this->info('Antivirus is working: clean file passed, test virus detected.');

        return self::SUCCESS;
    }
}
