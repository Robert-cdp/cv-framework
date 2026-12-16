# CV Framework ORM

The ORM is a lightweight active-record layer built on the framework's PDO connection manager and Query Builder. It has no Composer or third-party dependency.

## Bootstrap

`Application` configures the model connection resolver automatically. Create the application before using model classes:

```php
$app = Application::create($basePath);
```

## Model

```php
namespace App\Models;

use CV\System\Database\ORM\Model;

final class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password'];
    protected array $hidden = ['password'];
    protected array $casts = ['id' => 'integer', 'active' => 'boolean'];
}
```

## Queries

```php
User::all();
User::find(1);
User::where('active', 1)->orderBy('name')->get();
User::where('email', 'ada@example.com')->first();
User::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => '...']);

$user = User::find(1);
$user?->update(['name' => 'Ada Lovelace']);
$user?->delete();
```

## Relationships

```php
// User.php
public function posts(): HasMany
{
    return $this->hasMany(Post::class);
}

// Post.php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}
```

Supported relation helpers: `hasOne`, `hasMany`, `belongsTo`, and `belongsToMany`. `HasOne` and `HasMany` support `create`; `HasMany` supports `save`; `BelongsTo` supports `associate` and `dissociate`; `BelongsToMany` supports `attach` and `detach`.

## Connection selection

Models use the default connection unless `$connection` names a configured connection:

```php
protected string $connection = 'mysql_reporting';
```

## Safety and current scope

- Mass assignment is controlled by `$fillable` / `$guarded`.
- `$hidden` and `$visible` control serialization.
- `$casts` supports integer, float, boolean, string, array/JSON, object, date, and datetime.
- All values are bound through prepared statements; identifiers are validated by the Query Builder.
- Relationship loading is lazy. Eager loading, pagination, soft deletes, events, accessors/mutators, and schema migrations are not part of this first ORM release.
