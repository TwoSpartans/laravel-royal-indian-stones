<?php

namespace App\Models;

use App\Support\SampleOffer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The one place for company details and stone trade terms shown on the website.
 */
#[Fillable([
    'brand_statement',
    'summary',
    'phone',
    'contact_hours',
    'map_url',
    'reply_time',
    'minimum_order',
    'container_quantity',
    'time_to_port',
    'payment_standard',
    'payment_custom',
    'port',
    'inspection',
    'registrations',
])]
class CompanySetting extends Model
{
    /**
     * The saved settings, or the starting values until somebody saves them. Read once per request.
     */
    public static function current(): self
    {
        if (! app()->bound(self::class)) {
            app()->instance(self::class, self::query()->first() ?? new self(self::defaults()));
        }

        return app(self::class);
    }

    /**
     * The map link and the CAPEXIL number start empty, so they stay hidden until they are entered.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'brand_statement' => 'Royal Indian Stones is the natural stone brand of Royal Indian Exports, Jodhpur, India.',
            'summary' => 'Royal Indian Stones is the natural stone brand of Royal Indian Exports, a registered Indian exporter, manufacturer and factory owner in Jodhpur.',
            'phone' => '+91 876 987 3114',
            'contact_hours' => '10 am to 7 pm, Indian Standard Time (IST)',
            'reply_time' => 'in 1-2 working days',
            'minimum_order' => 'One 20 ft container, about 27 tons',
            'container_quantity' => 'About 975 m² at 7-15 mm thick, down to 230 m² at 45-55 mm. This can vary by about 10% and depends on your port’s weight limit.',
            'time_to_port' => '3-4 weeks after a confirmed order or letter of credit, for standard sizes',
            'payment_standard' => 'Irrevocable letter of credit at sight, in favour of Royal Indian Exports',
            'payment_custom' => '50% in advance by bank transfer, and 50% against a scanned copy of the Bill of Lading',
            'port' => 'Mundra, India. Other ports on request.',
            'inspection' => 'We check every shipment. You may also appoint an independent inspector.',
            'registrations' => [
                ['name' => 'IEC (Importer Exporter Code)', 'meaning' => 'We are registered to export from India', 'number' => '1309006687'],
                ['name' => 'GST', 'meaning' => 'We are registered for tax in India', 'number' => '08ASYPP8166A1Z4'],
                ['name' => 'CAPEXIL', 'meaning' => 'We are registered with this export promotion council', 'number' => ''],
            ],
        ];
    }

    /**
     * Every registration for the settings page, including those without a number.
     *
     * @return list<array{name: string, meaning: string, number: string}>
     */
    public function allRegistrations(): array
    {
        return $this->registrations ?? self::defaults()['registrations'];
    }

    /**
     * The registrations with a number. "short" is the name without the words in brackets.
     *
     * @return list<array{name: string, short: string, meaning: string, number: string}>
     */
    public function publishedRegistrations(): array
    {
        return collect($this->allRegistrations())
            ->filter(fn (array $registration): bool => filled($registration['number']))
            ->map(fn (array $registration): array => [...$registration, 'short' => Str::before($registration['name'], ' (')])
            ->values()
            ->all();
    }

    /**
     * The rows of the trade terms table. The sample terms come from the sample shop settings.
     *
     * @return array<string, string>
     */
    public function tradeTerms(): array
    {
        return [
            'Minimum order' => $this->minimum_order,
            'Quantity per container' => $this->container_quantity,
            'Time to port' => $this->time_to_port,
            'Payment, standard orders' => $this->payment_standard,
            'Payment, custom orders' => $this->payment_custom,
            'Port of shipment' => $this->port,
            'Samples' => (new SampleOffer(SampleSetting::current()))->summary(),
            'Inspection' => $this->inspection,
        ];
    }

    /**
     * The phone number as a link target needs it, for example +918769873114.
     */
    public function phoneNumber(): string
    {
        return '+'.preg_replace('/\D/', '', (string) $this->phone);
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.ltrim($this->phoneNumber(), '+');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['registrations' => 'array'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance(self::class));
        static::deleted(fn () => app()->forgetInstance(self::class));
    }
}
