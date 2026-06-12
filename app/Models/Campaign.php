<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CampaignStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $attributes = [
        'status' => 'active',
        'collected_amount' => 0,
        'currency' => 'EUR',
    ];

    protected $fillable = [
        'title',
        'description',
        'goal_amount',
        'currency',
        'status',
        'ends_at',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'goal_amount' => 'integer',
            'collected_amount' => 'integer',
            'status' => CampaignStatus::class,
            'ends_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }
}
