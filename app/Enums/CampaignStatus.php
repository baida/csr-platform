<?php

declare(strict_types=1);

namespace App\Enums;

enum CampaignStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
