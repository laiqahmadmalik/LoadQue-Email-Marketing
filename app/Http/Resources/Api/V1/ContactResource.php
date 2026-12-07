<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactResource extends JsonResource
{
    /**
     * Transform the contact into a controlled API response.
     *
     * Only explicitly approved fields are returned.
     */
    public function toArray(Request $request): array
    {
        return [
            // Contact identifiers
            'id' => $this->id,
            'contact_id' => $this->contact_id,

            // Assigned categories
            'categories' => ContactCategoryResource::collection(
                $this->whenLoaded('categories')
            ),

            // Assigned tags
            'tags' => ContactTagResource::collection(
                $this->whenLoaded('tags')
            ),

            // Contact information
            'brokerage_name' => $this->brokerage_name,
            'contact' => $this->contact,
            'authorizing_authority' => $this->authorizing_authority,
            'email' => $this->email,
            'cell_phone' => $this->cell_phone,
            'address' => $this->address,
            'city' => $this->city,
            'province_state' => $this->province_state,
            'zip_code' => $this->zip_code,

            // Contact management statuses
            'duplicate_status' => $this->duplicate_status,
            'broker_status' => $this->broker_status,
            'email_status' => $this->email_status,
            'subscription_status' => $this->subscription_status,
            'unsubscribed_at' => $this->unsubscribed_at,
            'email_invalid_at' => $this->email_invalid_at,
            'last_delivered_at' => $this->last_delivered_at,
            'status_notes' => $this->status_notes,
            'phone_duplicate_status' => $this->phone_duplicate_status,
            'possible_duplicate' => $this->possible_duplicate,
            'duplicate_notes' => $this->duplicate_notes,

            // Deletion information
            'deleted_at' => $this->deleted_at,
            'deleted_by_name' => $this->when(
                isset($this->deleted_by_name),
                $this->deleted_by_name
            ),

            // Record timestamps
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
