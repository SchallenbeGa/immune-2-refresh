<?php

namespace App\Domains\Publishing\Models;

use App\Domains\Platform\Models\DataModel;
use App\Domains\Platform\Models\Form;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Website extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'template_type',
        'meta_title',
        'meta_description',
        'description',
        'theme',
        'is_published',
        'published_at',
        'settings',
        'custom_domain',
        'stripe_public_key',
        'stripe_secret_key',
        'stripe_webhook_secret',
        'stripe_enabled',
        'aliexpress_app_key',
        'aliexpress_app_secret',
        'aliexpress_enabled',
        'archived_at',
        'agent_workflow',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_published' => 'boolean',
        'stripe_enabled' => 'boolean',
        'aliexpress_enabled' => 'boolean',
        'stripe_secret_key' => 'encrypted',
        'stripe_webhook_secret' => 'encrypted',
        'aliexpress_app_secret' => 'encrypted',
        'agent_workflow' => 'array',
        'published_at' => 'datetime',
    ];

    public function pages()
    {
        return $this->hasMany(WebsitePage::class);
    }

    public function dataModels()
    {
        return $this->hasMany(DataModel::class);
    }

    public function customModels()
    {
        return $this->hasMany(\App\Domains\Platform\Models\CustomModel::class);
    }

    public function forms()
    {
        return $this->hasMany(Form::class);
    }

    public function orders()
    {
        return $this->hasMany(\App\Domains\Commerce\Models\Order::class);
    }

    public function payments()
    {
        return $this->hasMany(\App\Domains\Commerce\Models\Payment::class);
    }

    public function workflows()
    {
        return $this->hasMany(\App\Domains\Intelligence\Models\Workflow::class);
    }
}
