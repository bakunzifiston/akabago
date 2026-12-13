<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Models;

use Illuminate\Database\Eloquent\Model;

/** A language the platform knows about. The four role flags are independent and none is assumed. */
final class Language extends Model
{
    /** @var list<string> */
    protected $fillable = ['code', 'name_native', 'is_ui_language', 'is_content_language', 'is_instruction_language', 'is_audio_language'];

    /** @return array{is_ui_language: 'boolean', is_content_language: 'boolean', is_instruction_language: 'boolean', is_audio_language: 'boolean'} */
    protected function casts(): array
    {
        return ['is_ui_language' => 'boolean', 'is_content_language' => 'boolean', 'is_instruction_language' => 'boolean', 'is_audio_language' => 'boolean'];
    }
}
