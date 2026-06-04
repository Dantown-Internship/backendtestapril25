<?php

namespace App\Casts;

use Brick\Money\Money;
use Brick\Money\Currency;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class MoneyCast implements CastsAttributes
{
    /**
     * The currency code to use (defaults to NGN).
     */
    protected string $currency;

    public function __construct(string $currency = 'NGN')
    {
        $this->currency = $currency;
    }

    /**
     * Cast the stored decimal value into a Money object.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        if (is_null($value)) {
            return null;
        }

        return Money::of((string) $value, $this->currency);
    }

    /**
     * Prepare the Money object for database storage as a decimal string.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (is_null($value)) {
            return null;
        }

        if ($value instanceof Money) {
            return $value->getAmount()->__toString();
        }

        return (string) $value;
    }
}
