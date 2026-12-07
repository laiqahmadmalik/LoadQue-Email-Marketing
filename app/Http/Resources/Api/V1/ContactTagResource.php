<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactTagResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tag_code' => $this->tag_code,
            'name' => $this->name,

            // Number of contacts assigned to this tag.
            'contacts_count' => $this->whenCounted('contacts'),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}