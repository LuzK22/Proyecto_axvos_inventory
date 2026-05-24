<?php

namespace Tests\Concerns;

/**
 * Alias bajo el namespace Tests\Concerns del trait original Tests\SeedsRolesAndPermissions.
 *
 * Mantiene compatibilidad con tests existentes (Tests\SeedsRolesAndPermissions)
 * y permite el namespace organizado bajo Concerns que define el spec de Sprint 3.
 */
trait SeedsRolesAndPermissions
{
    use \Tests\SeedsRolesAndPermissions;
}
