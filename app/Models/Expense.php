<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Observers\ExpenseObserver;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy([ExpenseObserver::class])]
class Expense extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'user_id', 'title', 'amount', 'category'];

    protected $appends = ['amount_formatted', 'amount_value', 'currency'];

    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class . ':NGN',
        ];
    }

    /**
     * Get the formatted amount string (e.g., "NGN 100.50").
     */
    public function getAmountFormattedAttribute(): ?string
    {
        return $this->amount instanceof Money ? $this->amount->__toString() : null;
    }

    /**
     * Get the raw decimal amount value.
     */
    public function getAmountValueAttribute(): ?string
    {
        return $this->amount instanceof Money ? $this->amount->getAmount()->__toString() : null;
    }

    /**
     * Get the currency code.
     */
    public function getCurrencyAttribute(): ?string
    {
        return $this->amount instanceof Money ? $this->amount->getCurrency()->getCurrencyCode() : null;
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\CompanyScope);
    }
}
