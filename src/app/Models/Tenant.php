<?php

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonInterface;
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
    'name', 'slug', 'phone', 'address', 'description', 'logo_path', 'cover_path', 'currency',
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
     * Monto con el formato de la moneda del restaurante: "$ 12.50" (RNF-USA-03).
     */
    public function money(int|float|string|null $amount): string
    {
        $symbol = config("delivery.currencies.{$this->currency}.1", $this->currency);

        return $symbol.' '.number_format((float) $amount, 2, '.', ',');
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/'.$this->logo_path) : null;
    }

    /**
     * URL de la imagen de portada (banner del menú), o null si no tiene.
     */
    public function coverUrl(): ?string
    {
        return $this->cover_path ? asset('storage/'.$this->cover_path) : null;
    }

    /**
     * ¿Está dentro de su horario en ese momento? (RN-01, zona horaria APP_TIMEZONE).
     */
    public function isOpenAt(?CarbonInterface $at = null): bool
    {
        $at ??= now();
        $time = $at->format('H:i:s');

        return $this->businessHours()->withoutGlobalScopes()
            ->where('tenant_id', $this->id)
            ->where('day_of_week', $at->dayOfWeek)
            ->where('opens_at', '<=', $time)
            ->where('closes_at', '>', $time)
            ->exists();
    }

    /**
     * Próxima apertura dentro de los siguientes 7 días, para "Cerrado · abre a las 12:00".
     */
    public function nextOpeningAt(?CarbonInterface $from = null): ?CarbonInterface
    {
        $from ??= now();
        $hours = $this->businessHours()->withoutGlobalScopes()->where('tenant_id', $this->id)->get();

        for ($offset = 0; $offset <= 7; $offset++) {
            $day = $from->copy()->addDays($offset);

            $opening = $hours->where('day_of_week', $day->dayOfWeek)
                ->map(fn (BusinessHour $h) => $day->copy()->setTimeFromTimeString($h->opens_at))
                ->filter(fn (CarbonInterface $o) => $o->greaterThan($from))
                ->sort()
                ->first();

            if ($opening) {
                return $opening;
            }
        }

        return null;
    }

    /**
     * RN-01: activo, sin pausa y dentro del horario.
     */
    public function canReceiveOrders(?CarbonInterface $at = null): bool
    {
        return $this->is_active && ! $this->is_paused && $this->isOpenAt($at);
    }

    /**
     * Texto del estado para el menú público (RF-CAT-01, RF-CAT-05).
     */
    public function availabilityLabel(?CarbonInterface $at = null): string
    {
        if ($this->is_paused) {
            return __('Pausado');
        }

        if ($this->isOpenAt($at)) {
            return __('Abierto');
        }

        $next = $this->nextOpeningAt($at);

        return $next
            ? __('Cerrado · abre :when', ['when' => $next->isSameDay($at ?? now())
                ? __('a las :time', ['time' => $next->format('H:i')])
                : $next->translatedFormat('l').' '.__('a las :time', ['time' => $next->format('H:i')])])
            : __('Cerrado');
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
     * En la cola o el scheduler no hay request: se usan los de APP_URL.
     */
    public function url(string $path = '/'): string
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            $appUrl = parse_url((string) config('app.url'));
            $scheme = $appUrl['scheme'] ?? 'http';
            $port = $appUrl['port'] ?? null;
            $defaultPort = $scheme === 'https' ? 443 : 80;
        } else {
            $request = request();
            $scheme = $request->getScheme();
            $port = $request->getPort();
            $defaultPort = $request->isSecure() ? 443 : 80;
        }

        return $scheme.'://'.$this->host()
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
