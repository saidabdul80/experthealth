<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Records who did what to which record. Metadata must stay operational: never
 * pass clinical text, prompts, model output or secrets to this class.
 */
class AuditLogger
{
    /**
     * @param  array<string, scalar|list<string>|null>  $metadata
     */
    public function record(?User $actor, string $action, Model|string $resource, array $metadata = []): AuditLog
    {
        return AuditLog::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'resource_type' => $resource instanceof Model ? class_basename($resource) : $resource,
            'resource_id' => $resource instanceof Model ? $resource->getKey() : null,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
