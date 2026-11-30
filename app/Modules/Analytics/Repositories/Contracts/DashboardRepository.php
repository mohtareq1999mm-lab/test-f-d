<?php

namespace App\Modules\Analytics\Repositories\Contracts;

/**
 * The counts the admin dashboard shows.
 */
interface DashboardRepository
{
    /**
     * @return array<string, array<string, int>>
     */
    public function counts(): array;
}
