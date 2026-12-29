<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Translates;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use BelongsToBranch, Translates;

    protected string $branchFrom = 'schoolClass';

    protected $guarded = [];

    protected $casts = ['dob' => 'date', 'admission_date' => 'date'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function guardian()
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function marks()
    {
        return $this->hasMany(Mark::class);
    }

    public function remarks()
    {
        return $this->hasMany(Remark::class);
    }

    public function fees()
    {
        return $this->hasMany(Fee::class);
    }

    public function promotions()
    {
        return $this->hasMany(Promotion::class);
    }

    public function photoUrl(): string
    {
        return media($this->photo) ?? 'https://ui-avatars.com/api/?background=FFD75E&color=202D50&bold=true&name='.urlencode($this->name);
    }

    public function scopeActive($q)
    {
        return $q->where('status', 'active');
    }

    public function classLabel(): string
    {
        return trim(($this->schoolClass?->t('name') ?? '').' '.($this->section ? '('.$this->section->name.')' : ''));
    }

    /** Attendance summary for a month or all time. */
    public function attendanceSummary(?string $from = null, ?string $to = null): array
    {
        $q = $this->attendances();
        if ($from) {
            $q->where('date', '>=', $from);
        }
        if ($to) {
            $q->where('date', '<=', $to);
        }
        $c = $q->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $total = $c->sum();
        $attended = ($c['present'] ?? 0) + ($c['late'] ?? 0);

        return [
            'present' => (int) ($c['present'] ?? 0),
            'absent' => (int) ($c['absent'] ?? 0),
            'late' => (int) ($c['late'] ?? 0),
            'leave' => (int) ($c['leave'] ?? 0),
            'total' => (int) $total,
            'percent' => $total ? round($attended / $total * 100) : 0,
        ];
    }
}
