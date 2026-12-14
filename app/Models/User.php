<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name', 'email', 'password', 'role', 'phone', 'is_active',
    'user_type', 'shop_name', 'gst_number', 'city', 'state', 'address',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public const STAFF_ROLES = ['admin', 'super_admin', 'sub_admin', 'sales_executive'];

    public const FULL_ADMIN_ROLES = ['admin', 'super_admin', 'sub_admin'];

    public function isAdmin(): bool
    {
        return in_array($this->role, self::FULL_ADMIN_ROLES, true);
    }

    public function isSalesExecutive(): bool
    {
        return $this->role === 'sales_executive';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    public function canManageCatalog(): bool
    {
        return $this->isAdmin();
    }

    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    /** Sales executives can create shop retailers for placing orders. */
    public function canCreateShopUsers(): bool
    {
        return $this->isAdmin() || $this->isSalesExecutive();
    }

    public function canPlaceOrdersForShops(): bool
    {
        return $this->isAdmin() || $this->isSalesExecutive();
    }

    /** Admin + sales manager: invoices, tracking, order ops. */
    public function canManageOrderOps(): bool
    {
        return $this->isStaff();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super admin',
            'admin' => 'Admin',
            'sub_admin' => 'Sub admin',
            'sales_executive' => 'Sales manager',
            default => 'Retailer',
        };
    }

    public function isShop(): bool
    {
        return $this->user_type === 'shop';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function placedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'placed_by_user_id');
    }
}
