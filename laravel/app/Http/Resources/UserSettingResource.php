<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserSettingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'currency_code' => $this->currency_code,
            'notifications_enabled' => $this->notifications_enabled,
            'budget_alert_enabled' => $this->budget_alert_enabled,
            'updated_at' => $this->updated_at,
        ];
    }
}
