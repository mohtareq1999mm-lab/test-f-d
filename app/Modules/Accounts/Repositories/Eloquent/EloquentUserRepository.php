<?php

namespace App\Modules\Accounts\Repositories\Eloquent;

use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Core\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentUserRepository implements UserRepository
{
    public function findOrFail(int|string $id): User
    {
        return User::query()->findOrFail($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function findByColumn(string $column, string $value): ?User
    {
        return User::query()->where($column, $value)->first();
    }

    public function findByGoogleIdentity(string $subject, string $email): ?User
    {
        return User::query()
            ->where('google_id', $subject)
            ->orWhere('email', $email)
            ->first();
    }

    public function create(array $attributes): User
    {
        return User::create($attributes);
    }

    public function forceCreate(array $attributes): User
    {
        return User::forceCreate($attributes);
    }

    public function tokenVersion(int|string $userId): int
    {
        return (int) User::query()->whereKey($userId)->value('token_version');
    }

    public function count(): int
    {
        return User::query()->count();
    }

    public function paginateForAdmin(array $data, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->with('roles')
            ->when(
                isset($data['q']),
                fn ($query) => $query->where(function ($inner) use ($data): void {
                    $term = '%'.$data['q'].'%';
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('mobile', 'like', $term);
                }),
            )
            ->when(isset($data['status']), fn ($query) => $query->where('status', $data['status']))
            ->when(
                isset($data['role']),
                fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('name', $data['role'])),
            )
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
