<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'category_code' => $this->category_code,
            'name' => $this->name,
            'description' => $this->description,
            'contact_count' => $this->whenCounted('contacts'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}