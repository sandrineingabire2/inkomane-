<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeBaseCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get articles in this category
     */
    public function articles(): HasMany
    {
        return $this->hasMany(KnowledgeBaseArticle::class, 'category_id');
    }
}

class KnowledgeBaseArticle extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'category_id',
        'author_id',
        'status',
        'tags',
        'views_count',
        'rating',
        'rating_count',
        'is_featured',
        'published_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
    ];

    /**
     * Get the category that owns the article
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBaseCategory::class, 'category_id');
    }

    /**
     * Get the author of the article
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Get ratings for the article
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(ArticleRating::class, 'article_id');
    }

    /**
     * Scope for published articles
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Scope for featured articles
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }
}

class ArticleRating extends Model
{
    use HasFactory;

    protected $fillable = [
        'article_id',
        'user_id',
        'rating',
        'comment',
    ];

    /**
     * Get the article that owns the rating
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBaseArticle::class, 'article_id');
    }

    /**
     * Get the user that made the rating
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

class HelplineCall extends Model
{
    use HasFactory;

    protected $fillable = [
        'call_id',
        'caller_name',
        'caller_phone',
        'caller_email',
        'call_summary',
        'call_type',
        'call_outcome',
        'agent_id',
        'ticket_id',
        'call_started_at',
        'call_ended_at',
        'duration_minutes',
    ];

    protected $casts = [
        'call_started_at' => 'datetime',
        'call_ended_at' => 'datetime',
    ];

    /**
     * Generate unique call ID
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($call) {
            if (empty($call->call_id)) {
                $call->call_id = 'CALL-' . strtoupper(uniqid());
            }
        });
    }

    /**
     * Get the agent that handled the call
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /**
     * Get the ticket created from this call
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
