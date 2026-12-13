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

    /** Container key for the per-request cached active period id (resets between test apps). */
    private const CACHE_KEY = 'period.active_id';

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
        if (app()->has(self::CACHE_KEY)) {
            return app(self::CACHE_KEY);
        }
        // Guard for boot/migration/test states where the table may not exist yet.
        $id = Schema::hasTable('periods')
            ? static::where('is_active', true)->orderByDesc('id')->value('id')
            : null;
        app()->instance(self::CACHE_KEY, $id);
        return $id;
    }

    /** Clear the cached active id (call after opening/closing a period in-request). */
    public static function flushActive(): void
    {
        app()->forgetInstance(self::CACHE_KEY);
    }
}
