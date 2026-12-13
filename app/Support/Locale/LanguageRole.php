<?php

declare(strict_types=1);

namespace App\Support\Locale;

/**
 * The four different things "language" can mean in AkabaGO.
 *
 * Each role has its own configuration, its own storage and its own owner. Code must
 * always say WHICH role it means. A bare "locale" string is only ever an interface locale.
 */
enum LanguageRole: string
{
    /** Language of the UI an adult sees. Owned by the user. */
    case Interface = 'interface';

    /** Language of learning content presented to a learner. Chosen by a guardian or teacher. */
    case Content = 'content';

    /** Language in which a class is taught. Recorded by the school, never inferred. */
    case Instruction = 'instruction';

    /** Language and pronunciation of recorded audio. Belongs to the audio asset. */
    case Audio = 'audio';
}
