<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AiConversation extends Model
{
    protected $connection = 'pgsql';
    protected $table = 't_ai_conversations';
    protected $fillable = [
        'session_id',
        'user_type',
        'user_id',
        'question',
        'retrieved_context',
        'answer',
        'embedding_model',
        'llm_model',
        'response_time_ms',
        'retrieved_documents',
        'confidence_score',
        'is_helpful',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_helpful' => 'boolean',
        'confidence_score' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (Auth::check()) {
                $model->created_by = Auth::id();
                $model->updated_by = Auth::id();
            }
        });

        static::updating(function ($model) {
            if (Auth::check()) {
                $model->updated_by = Auth::id();
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
