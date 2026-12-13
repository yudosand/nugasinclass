<?php

namespace App\Models;

use App\Models\Scopes\ActivePeriodScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientCourse extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_name',
        'course_code',
        'period_id',
    ];

    protected static function booted(): void
    {
        // Every read is scoped to the active period (backoffice & client see current semester only).
        static::addGlobalScope(new ActivePeriodScope);
        // Every new course is tagged with the active period automatically.
        static::creating(function (ClientCourse $course) {
            if ($course->period_id === null) {
                $course->period_id = Period::activeId();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function period()
    {
        return $this->belongsTo(Period::class);
    }

    public function progresses()
    {
        return $this->hasMany(AcademicProgress::class)->orderBy('session_number');
    }
}
