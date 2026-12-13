<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use RuntimeException;

/** Thrown when code tries to create or move a record into a school other than the active one. */
final class TenantMismatchException extends RuntimeException {}
