<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Restaurante de la plataforma. No usa BelongsToTenant: es la raíz.
 */
#[Fillable([
    'name', 'slug', 'phone', 'address', 'description', 'logo_path', 'currency',
    'is_active', 'is_paused', 'accepts_delivery', 'accepts_pickup',
    'accepts_cash', 'accepts_card', 'prep_time_minutes', 'pickup_min_order',
])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_paused' => 'boolean',
            'accepts_delivery' => 'boolean',
            'accepts_pickup' => 'boolean',
            'accepts_cash' => 'boolean',
            'accepts_card' => 'boolean',
            'prep_time_minutes' => 'integer',
            'pickup_min_order' => 'decimal:2',
            'order_sequence' => 'integer',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function admins(): HasMany
    {
        return $this->users()->where('role', UserRole::Admin);
    }

    /**
     * @return HasMany<BusinessHour, $this>
     */
    public function businessHours(): HasMany
    {
        return $this->hasMany(BusinessHour::class)->orderBy('day_of_week')->orderBy('opens_at');
    }

    /**
     * @return HasMany<DeliveryZone, $this>
     */
    public function deliveryZones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class);
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Prefijo del código de pedido: 3 primeras letras del slug en mayúsculas (RN-50).
     */
    public function orderPrefix(): string
    {
        return strtoupper(substr(str_replace('-', '', $this->slug), 0, 3));
    }

    /**
     * Host del subdominio: pizzeria.localhost
     */
    public function host(): string
    {
        return $this->slug.'.'.config('app.central_domain');
    }

    /**
     * URL absoluta del subdominio del tenant, conservando el esquema y
     * el puerto del request actual (http://pizzeria.localhost:8002/login).
     */
    public function url(string $path = '/'): string
    {
        $request = request();
        $port = $request->getPort();
        $defaultPort = $request->isSecure() ? 443 : 80;

        return $request->getScheme().'://'.$this->host()
            .($port && $port !== $defaultPort ? ':'.$port : '')
            .'/'.ltrim($path, '/');
    }

    /**
     * Genera un slug único a partir del nombre: pizzeria-don-mario,
     * pizzeria-don-mario-1, pizzeria-don-mario-2… (RF-TEN-02).
     */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'restaurante';

        if (in_array($base, config('delivery.reserved_slugs'), true)) {
            $base .= '-restaurante';
        }

        $slug = $base;
        $i = 1;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
