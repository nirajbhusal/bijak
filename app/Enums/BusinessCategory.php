<?php

namespace App\Enums;

/**
 * Common business types in Nepal. The billing core is identical for all of them;
 * the category only switches on optional features and picks sensible defaults.
 */
enum BusinessCategory: string
{
    case Kirana = 'kirana';                 // grocery / general store
    case Retail = 'retail';
    case Wholesale = 'wholesale';           // trading / distributor
    case Restaurant = 'restaurant';
    case Cafe = 'cafe';
    case TeaShop = 'tea_shop';
    case Bakery = 'bakery';                 // bakery / sweets
    case Hotel = 'hotel';                   // hotel / lodge
    case Pharmacy = 'pharmacy';
    case Hardware = 'hardware';             // hardware / construction material
    case Electronics = 'electronics';       // electronics / mobile
    case Clothing = 'clothing';             // garments / footwear / fancy
    case Stationery = 'stationery';         // books / stationery
    case Cosmetics = 'cosmetics';
    case Jewellery = 'jewellery';
    case Furniture = 'furniture';
    case AutoParts = 'auto_parts';          // parts / workshop
    case Agrovet = 'agrovet';
    case Liquor = 'liquor';
    case Services = 'services';             // consultancy, salon, repair, etc.

    /** @return list<string> optional feature flags for this category */
    public function features(): array
    {
        return match ($this) {
            self::Restaurant, self::Cafe => ['tables', 'kitchen_order', 'service_charge'],
            self::TeaShop, self::Bakery => ['quick_sale'],
            self::Hotel => ['tables', 'rooms', 'service_charge'],
            self::Pharmacy, self::Agrovet => ['batch_expiry', 'barcode'],
            self::Kirana, self::Retail, self::Cosmetics, self::Stationery => ['quick_sale', 'barcode'],
            self::Clothing => ['variants', 'barcode'],
            self::Electronics => ['serial_numbers', 'warranty'],
            self::Hardware, self::Wholesale, self::Furniture => ['challan', 'credit_sales', 'multiple_units'],
            self::AutoParts => ['job_card', 'barcode'],
            self::Jewellery => ['weight_pricing'],
            self::Liquor => ['excise', 'barcode'],
            self::Services => ['tds'],
        };
    }

    /** English and Nepali display names. */
    public function label(): string
    {
        return self::LABELS[$this->value][0];
    }

    public function labelNe(): string
    {
        return self::LABELS[$this->value][1];
    }

    private const LABELS = [
        'kirana' => ['Kirana / Grocery', 'किराना पसल'],
        'retail' => ['General Retail', 'खुद्रा पसल'],
        'wholesale' => ['Wholesale / Trading', 'थोक व्यापार'],
        'restaurant' => ['Restaurant', 'रेस्टुरेन्ट'],
        'cafe' => ['Cafe', 'क्याफे'],
        'tea_shop' => ['Tea Shop', 'चिया पसल'],
        'bakery' => ['Bakery / Sweets', 'बेकरी / मिठाई'],
        'hotel' => ['Hotel / Lodge', 'होटल / लज'],
        'pharmacy' => ['Pharmacy', 'औषधि पसल'],
        'hardware' => ['Hardware', 'हार्डवेयर'],
        'electronics' => ['Electronics / Mobile', 'इलेक्ट्रोनिक्स / मोबाइल'],
        'clothing' => ['Clothing / Footwear', 'कपडा / जुत्ता'],
        'stationery' => ['Books / Stationery', 'पुस्तक / स्टेसनरी'],
        'cosmetics' => ['Cosmetics', 'कस्मेटिक्स'],
        'jewellery' => ['Jewellery', 'गहना पसल'],
        'furniture' => ['Furniture', 'फर्निचर'],
        'auto_parts' => ['Auto Parts / Workshop', 'अटो पार्ट्स / वर्कशप'],
        'agrovet' => ['Agrovet', 'एग्रोभेट'],
        'liquor' => ['Liquor Store', 'मदिरा पसल'],
        'services' => ['Services', 'सेवा व्यवसाय'],
    ];

    /** Human-readable name for a feature flag returned by features(). */
    public static function featureLabel(string $feature): string
    {
        return [
            'tables' => 'Table orders',
            'kitchen_order' => 'Kitchen order tickets',
            'service_charge' => 'Service charge',
            'quick_sale' => 'One-tap quick sale',
            'rooms' => 'Room billing',
            'batch_expiry' => 'Batch and expiry tracking',
            'barcode' => 'Barcode scanning',
            'variants' => 'Size and colour variants',
            'serial_numbers' => 'Serial / IMEI numbers',
            'warranty' => 'Warranty tracking',
            'challan' => 'Delivery challan',
            'credit_sales' => 'Credit sales (उधारो)',
            'multiple_units' => 'Multiple units',
            'job_card' => 'Job cards',
            'weight_pricing' => 'Pricing by weight',
            'excise' => 'Excise duty',
            'tds' => 'TDS certificates',
        ][$feature];
    }
}
