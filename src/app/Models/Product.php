<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ClearsMenuCache;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Producto del menú (RF-MEN-02). SoftDeletes para no romper pedidos (RN-70).
 */
#[Fillable(['tenant_id', 'category_id', 'name', 'description', 'price', 'image_path', 'is_available', 'stock', 'position'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use BelongsToTenant, ClearsMenuCache, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
            'stock' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ModifierGroup, $this>
     */
    public function modifierGroups(): HasMany
    {
        return $this->hasMany(ModifierGroup::class)->orderBy('position')->orderBy('id');
    }

    /**
     * URL pública de la imagen (disco "public"), o null si no tiene.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * ¿Lleva control de existencias? (stock null = se vende sin límite).
     */
    public function tracksStock(): bool
    {
        return $this->stock !== null;
    }

    /**
     * Agotado: lo marcó el personal o se quedó sin existencias.
     */
    public function isSoldOut(): bool
    {
        return ! $this->is_available || ($this->tracksStock() && $this->stock <= 0);
    }

    /**
     * Quedan pocas unidades ("¡Últimas N!" en la tienda).
     */
    public function isLowStock(): bool
    {
        return $this->tracksStock() && $this->stock > 0 && $this->stock <= config('delivery.stock.low_threshold');
    }

    /**
     * Disponible para pedir: marcado como disponible, con existencias (o sin control de stock)
     * y con su categoría activa (RN-02).
     */
    #[Scope]
    protected function orderable(Builder $query): void
    {
        $query->where('is_available', true)
            ->where(fn (Builder $q) => $q->whereNull('stock')->orWhere('stock', '>', 0))
            ->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }
}
