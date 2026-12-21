<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RevisionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $row = (array) $this->resource;
        // Rows read from the database hold the report as JSON text.
        $row['report'] = is_string($row['report'] ?? null) ? json_decode($row['report'], true) : $row['report'] ?? null;

        return $row;
    }
}
