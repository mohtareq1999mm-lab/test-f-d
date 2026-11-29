<?php

namespace App\Modules\Catalog\Support;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A tree the Admin builds to any depth. Children are ordered inside their own
 * level, and a hidden node is hidden from the public side at every level, not
 * only at the top.
 */
trait HasTree
{
    public function children(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id')->orderBy('position');
    }

    /**
     * Every level below this node, for the admin tree.
     */
    public function childrenRecursive(): HasMany
    {
        return $this->children()->with('childrenRecursive');
    }

    /**
     * Every visible level below this node, for the public side.
     */
    public function visibleChildren(): HasMany
    {
        return $this->children()->where('is_hidden', false)->with('visibleChildren');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * The ids of every node below this one. The Admin tree is small and edited
     * by hand, so walking it is cheaper to read than a recursive SQL query.
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $ids = [];

        foreach ($this->children()->get() as $child) {
            $ids[] = (int) $child->getKey();
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }

    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
    }
}
