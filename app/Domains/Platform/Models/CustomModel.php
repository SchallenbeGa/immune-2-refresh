<?php

namespace App\Domains\Platform\Models;

use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomModel extends Model
{
    use HasFactory;

    protected $fillable = ['website_id', 'name', 'slug', 'fields', 'relationships', 'icon', 'description'];

    protected $casts = [
        'fields' => 'array', // [{ name, type, label, required, rules }]
        'relationships' => 'array', // [{ type, target_model_id, foreign_key, local_key }]
    ];

    public function website()
    {
        return $this->belongsTo(Website::class);
    }

    public function entries()
    {
        return $this->hasMany(CustomEntry::class);
    }

    /**
     * Get relationship configuration
     */
    public function getRelationships()
    {
        return $this->relationships ?? [];
    }

    /**
     * Check if model has a specific relationship
     */
    public function hasRelationship($name)
    {
        $relationships = $this->getRelationships();

        return collect($relationships)->contains('name', $name);
    }

    /**
     * Get related entries for a specific relationship
     */
    public function getRelatedEntries($entryId, $relationshipName)
    {
        $relationship = collect($this->getRelationships())
            ->firstWhere('name', $relationshipName);

        if (! $relationship) {
            return collect();
        }

        $targetModel = self::find($relationship['target_model_id']);
        if (! $targetModel) {
            return collect();
        }

        // For belongsTo: get single related entry
        if ($relationship['type'] === 'belongsTo') {
            $entry = CustomEntry::where('custom_model_id', $this->id)
                ->find($entryId);

            if (! $entry) {
                return null;
            }

            $foreignId = $entry->data[$relationship['foreign_key']] ?? null;

            return $targetModel->entries()->find($foreignId);
        }

        // For hasMany: get all related entries
        if ($relationship['type'] === 'hasMany') {
            return $targetModel->entries()
                ->whereJsonContains('data->'.$relationship['foreign_key'], $entryId)
                ->get();
        }

        return collect();
    }
}
