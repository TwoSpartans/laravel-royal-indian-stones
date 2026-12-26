<?php

namespace App\Support;

use App\Models\SampleSetting;

/**
 * The sample terms in the words customers read. Every page and email uses these, so they always agree.
 */
final readonly class SampleOffer
{
    public function __construct(private SampleSetting $settings) {}

    public static function money(float|string|null $amount): string
    {
        $amount = (float) $amount;

        return '$'.number_format($amount, floor($amount) === $amount ? 0 : 2);
    }

    public static function kg(float|string|null $weight): string
    {
        return rtrim(rtrim(number_format((float) $weight, 2, '.', ''), '0'), '.').' kg';
    }

    public function size(): string
    {
        return $this->settings->standard_sample_dimensions;
    }

    public function slabPrice(): string
    {
        return self::money($this->settings->standard_first_price).' for the first sample, then '.self::money($this->settings->standard_additional_price).' each';
    }

    /**
     * The sample terms in full sentences, for the FAQ and the trade terms table.
     */
    public function summary(): string
    {
        $usd = fn (mixed $amount): string => 'USD '.ltrim(self::money($amount), '$');

        return collect([
            'A standard sample is '.$this->size().' and costs '.$usd($this->settings->standard_first_price).', with each additional sample at '.$usd($this->settings->standard_additional_price).'.',
            $this->settings->shipping_is_free ? 'Shipping is free to the countries listed at checkout.' : 'Shipping is '.$usd($this->settings->shipping_amount).' per order.',
            $this->dispatch() === null ? null : $this->dispatch().'.',
            $this->refunds(),
        ])->filter()->implode(' ');
    }

    public function weightPrice(): string
    {
        return self::money($this->settings->weight_base_price).' for the first '.self::kg($this->settings->weight_base_kg).', then '.self::money($this->settings->weight_additional_price_per_kg).' per kg';
    }

    public function shipping(): string
    {
        return $this->settings->shipping_is_free ? 'Free shipping' : self::money($this->settings->shipping_amount).' shipping per order';
    }

    public function dispatch(): ?string
    {
        return filled($this->settings->dispatch_time) ? 'Dispatched in '.$this->settings->dispatch_time : null;
    }

    public function refunds(): ?string
    {
        return filled($this->settings->refund_note) ? $this->settings->refund_note : null;
    }

    public function stoneNote(): ?string
    {
        return $this->settings->variation_disclaimer;
    }

    public function weightNote(): ?string
    {
        return $this->settings->weight_piece_disclaimer;
    }
}
