<?php

declare(strict_types=1);

use App\Modules\Activities\ActivitiesServiceProvider;
use App\Modules\Content\ContentServiceProvider;
use App\Modules\Curriculum\CurriculumServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\People\PeopleServiceProvider;
use App\Modules\Portal\PortalServiceProvider;
use App\Modules\Public\PublicServiceProvider;
use App\Modules\Schools\SchoolsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    CurriculumServiceProvider::class,
    ContentServiceProvider::class,
    ActivitiesServiceProvider::class,
    SchoolsServiceProvider::class,
    PeopleServiceProvider::class,
    PortalServiceProvider::class,
    PublicServiceProvider::class,
];
