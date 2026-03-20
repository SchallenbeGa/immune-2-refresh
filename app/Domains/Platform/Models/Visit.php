<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Jenssegers\Agent\Agent;

/**
 * @property int $id
 * @property string $ip_address
 * @property string $url
 * @property string $http_method
 * @property string $user_agent
 * @property string|null $referer
 * @property string|null $country
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read mixed $browser
 * @property-read mixed $os
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Visit newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Visit newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Visit query()
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereCountry($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereHttpMethod($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereIpAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereReferer($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Visit whereUserAgent($value)
 *
 * @mixin \Eloquent
 */
class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_address',
        'url',
        'http_method',
        'user_agent',
        'referer',
        'country',
    ];

    public function getBrowserAttribute(): bool|string
    {
        $agent = new Agent;
        $agent->setUserAgent($this->user_agent);

        return $agent->browser();
    }

    public function getOsAttribute(): bool|string
    {
        $agent = new Agent;
        $agent->setUserAgent($this->user_agent);

        return $agent->platform();
    }
}
