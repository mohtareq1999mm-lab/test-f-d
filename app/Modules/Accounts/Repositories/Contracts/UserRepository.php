<?php

namespace App\Modules\Accounts\Repositories\Contracts;

use App\Modules\Core\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepository
{
    public function findOrFail(int|string $id): User;

    public function findByEmail(string $email): ?User;

    /**
     * Find by one column, the way a sign-in identifier is matched (email or mobile).
     */
    public function findByColumn(string $column, string $value): ?User;

    public function findByGoogleIdentity(string $subject, string $email): ?User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    /**
     * Create bypassing mass assignment, for fields the model keeps guarded.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function forceCreate(array $attributes): User;

    public function tokenVersion(int|string $userId): int;

    public function count(): int;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator;
}
