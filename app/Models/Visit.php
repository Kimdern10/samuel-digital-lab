<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One page opened by someone visiting the website.
 *
 * @property int $id
 * @property string $visited_on The day in Nigeria (Y-m-d)
 * @property string $visitor A code that changes every day; it cannot be turned back into a person
 * @property string $path
 * @property string|null $source The website they came from
 * @property string $device
 * @property string $browser
 * @property Carbon|null $created_at
 */
class Visit extends Model
{
    public const TIMEZONE = 'Africa/Lagos';

    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['visited_on', 'visitor', 'path', 'source', 'device', 'browser'];

    /**
     * Today's date in Nigeria.
     */
    public static function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }
}
