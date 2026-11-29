<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group', 'updated_by'];

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /**
     * The stored text turned back into the type the setting declares.
     */
    public function typedValue(): mixed
    {
        return match ($this->type) {
            'integer' => $this->value === null ? null : (int) $this->value,
            'boolean' => $this->value === null ? null : filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => $this->value === null ? null : json_decode($this->value, true),
            default => $this->value,
        };
    }

    public function storeTypedValue(mixed $value): void
    {
        $this->value = match ($this->type) {
            'json' => $value === null ? null : json_encode($value, JSON_UNESCAPED_UNICODE),
            'boolean' => $value === null ? null : ($value ? '1' : '0'),
            default => $value === null ? null : (string) $value,
        };
    }
}
