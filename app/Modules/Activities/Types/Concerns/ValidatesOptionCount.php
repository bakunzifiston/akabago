<?php

declare(strict_types=1);

namespace App\Modules\Activities\Types\Concerns;

use Illuminate\Support\Facades\Validator;

trait ValidatesOptionCount
{
    /**
     * @param  array<string, mixed>  $config
     * @return array{options: int}
     */
    public function validateConfig(array $config): array
    {
        $data = Validator::make($config, ['options' => ['required', 'integer', 'between:2,4']])->validate();

        return ['options' => (int) $data['options']];
    }
}
