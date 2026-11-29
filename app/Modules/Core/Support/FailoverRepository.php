<?php

namespace App\Modules\Core\Support;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Throwable;

/**
 * Redis is the primary cache. If it starts failing, this repository stops
 * calling it for a cooldown period and serves the database store instead, so
 * the platform keeps working with a slower cache rather than falling over.
 *
 * Stores are resolved lazily: a primary that cannot even be constructed
 * (missing client, bad connection string) is treated like any other failure.
 *
 * @implements \ArrayAccess<string, mixed>
 */
class FailoverRepository implements \ArrayAccess, Repository
{
    public function __construct(
        private readonly Closure $primary,
        private readonly Closure $fallback,
        private readonly CircuitBreaker $breaker,
    ) {}

    public function has($key): bool
    {
        return $this->run(fn (Repository $store) => $store->has($key));
    }

    public function get($key, $default = null): mixed
    {
        return $this->run(fn (Repository $store) => $store->get($key, $default));
    }

    public function many(array $keys): array
    {
        return $this->run(fn (Repository $store) => $store->many($keys));
    }

    public function put($key, $value, $ttl = null): bool
    {
        return $this->run(fn (Repository $store) => $store->put($key, $value, $ttl));
    }

    public function putMany(array $values, $ttl = null): bool
    {
        return $this->run(fn (Repository $store) => $store->putMany($values, $ttl));
    }

    public function add($key, $value, $ttl = null): bool
    {
        return $this->run(fn (Repository $store) => $store->add($key, $value, $ttl));
    }

    public function increment($key, $value = 1): int|bool
    {
        return $this->run(fn (Repository $store) => $store->increment($key, $value));
    }

    public function decrement($key, $value = 1): int|bool
    {
        return $this->run(fn (Repository $store) => $store->decrement($key, $value));
    }

    public function forever($key, $value): bool
    {
        return $this->run(fn (Repository $store) => $store->forever($key, $value));
    }

    public function remember($key, $ttl, Closure $callback): mixed
    {
        return $this->run(fn (Repository $store) => $store->remember($key, $ttl, $callback));
    }

    public function sear($key, Closure $callback): mixed
    {
        return $this->run(fn (Repository $store) => $store->sear($key, $callback));
    }

    public function rememberForever($key, Closure $callback): mixed
    {
        return $this->run(fn (Repository $store) => $store->rememberForever($key, $callback));
    }

    public function pull($key, $default = null): mixed
    {
        return $this->run(fn (Repository $store) => $store->pull($key, $default));
    }

    public function forget($key): bool
    {
        return $this->run(fn (Repository $store) => $store->forget($key));
    }

    public function touch($key, $ttl): bool
    {
        return $this->run(fn (Repository $store) => $store->touch($key, $ttl));
    }

    public function flush(): bool
    {
        return $this->run(fn (Repository $store) => $store->flush());
    }

    public function set($key, $value, $ttl = null): bool
    {
        return $this->put($key, $value, $ttl);
    }

    public function delete($key): bool
    {
        return $this->forget($key);
    }

    public function clear(): bool
    {
        return $this->flush();
    }

    public function getMultiple($keys, $default = null): iterable
    {
        return $this->many(is_array($keys) ? $keys : iterator_to_array($keys));
    }

    public function setMultiple($values, $ttl = null): bool
    {
        return $this->putMany(is_array($values) ? $values : iterator_to_array($values), $ttl);
    }

    public function deleteMultiple($keys): bool
    {
        $deleted = true;

        foreach (is_array($keys) ? $keys : iterator_to_array($keys) as $key) {
            $deleted = $this->forget($key) && $deleted;
        }

        return $deleted;
    }

    public function getStore(): mixed
    {
        return $this->breaker->isOpen() ? ($this->fallback)() : ($this->primary)();
    }

    public function offsetExists(mixed $key): bool
    {
        return $this->has($key);
    }

    public function offsetGet(mixed $key): mixed
    {
        return $this->get($key);
    }

    public function offsetSet(mixed $key, mixed $value): void
    {
        $this->put($key, $value);
    }

    public function offsetUnset(mixed $key): void
    {
        $this->forget($key);
    }

    private function run(Closure $operation): mixed
    {
        if ($this->breaker->isOpen()) {
            return $operation(($this->fallback)());
        }

        try {
            $result = $operation(($this->primary)());
            $this->breaker->recordSuccess();

            return $result;
        } catch (Throwable $e) {
            $this->breaker->recordFailure();

            report($e);

            return $operation(($this->fallback)());
        }
    }
}
