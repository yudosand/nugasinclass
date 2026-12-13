<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Period extends Model
{
    protected $fillable = ['label', 'is_active', 'opened_at', 'closed_at'];

    protected $casts = [
        'is_active' => 'boolean',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /** Per-request cache of the active period id. */
    private static ?int $activeIdCache = null;
    private static bool $activeIdResolved = false;

    public function courses()
    {
        return $this->hasMany(ClientCourse::class);
    }

    public static function active(): ?self
    {
        $id = static::activeId();
        return $id ? static::find($id) : null;
    }

    public static function activeId(): ?int
    {
        if (static::$activeIdResolved) {
            return static::$activeIdCache;
        }
        static::$activeIdResolved = true;
        // Guard for boot/migration/test states where the table may not exist yet.
        static::$activeIdCache = Schema::hasTable('periods')
            ? static::where('is_active', true)->orderByDesc('id')->value('id')
            : null;
        return static::$activeIdCache;
    }

    /** Clear the cached active id (call after opening/closing a period in-request). */
    public static function flushActive(): void
    {
        static::$activeIdResolved = false;
        static::$activeIdCache = null;
    }
}
