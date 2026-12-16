<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Approximate map positions for the member map. Members are placed by city inside Bangladesh
 * (major cities only) and by country everywhere else, never by street address.
 */
final class Places
{
    /** Country => [lat, lng] (rough centre, or the main city for small or very large countries). */
    public const COUNTRIES = [
        'Afghanistan' => [34.5, 69.2], 'Albania' => [41.3, 19.8], 'Algeria' => [36.7, 3.1], 'Argentina' => [-34.6, -58.4],
        'Australia' => [-33.9, 151.2], 'Austria' => [48.2, 16.4], 'Bahrain' => [26.2, 50.6], 'Bangladesh' => [23.9, 90.0],
        'Belgium' => [50.8, 4.4], 'Bhutan' => [27.5, 89.6], 'Brazil' => [-23.6, -46.6], 'Brunei' => [4.9, 114.9],
        'Canada' => [43.7, -79.4], 'Chile' => [-33.4, -70.7], 'China' => [39.9, 116.4], 'Colombia' => [4.7, -74.1],
        'Czech Republic' => [50.1, 14.4], 'Denmark' => [55.7, 12.6], 'Egypt' => [30.0, 31.2], 'Estonia' => [59.4, 24.7],
        'Finland' => [60.2, 24.9], 'France' => [48.9, 2.3], 'Germany' => [51.2, 10.4], 'Greece' => [38.0, 23.7],
        'Hong Kong' => [22.3, 114.2], 'Hungary' => [47.5, 19.0], 'India' => [22.6, 79.0], 'Indonesia' => [-6.2, 106.8],
        'Iran' => [35.7, 51.4], 'Iraq' => [33.3, 44.4], 'Ireland' => [53.3, -6.3], 'Israel' => [32.1, 34.8],
        'Italy' => [41.9, 12.5], 'Japan' => [35.7, 139.7], 'Jordan' => [31.9, 35.9], 'Kazakhstan' => [51.2, 71.4],
        'Kenya' => [-1.3, 36.8], 'Kuwait' => [29.4, 48.0], 'Lebanon' => [33.9, 35.5], 'Luxembourg' => [49.6, 6.1],
        'Malaysia' => [3.1, 101.7], 'Maldives' => [4.2, 73.5], 'Mexico' => [19.4, -99.1], 'Morocco' => [34.0, -6.8],
        'Myanmar' => [16.8, 96.2], 'Nepal' => [27.7, 85.3], 'Netherlands' => [52.4, 4.9], 'New Zealand' => [-36.8, 174.8],
        'Nigeria' => [6.5, 3.4], 'Norway' => [59.9, 10.8], 'Oman' => [23.6, 58.4], 'Pakistan' => [30.4, 69.3],
        'Philippines' => [14.6, 121.0], 'Poland' => [52.2, 21.0], 'Portugal' => [38.7, -9.1], 'Qatar' => [25.3, 51.5],
        'Romania' => [44.4, 26.1], 'Russia' => [55.8, 37.6], 'Saudi Arabia' => [24.7, 46.7], 'Singapore' => [1.35, 103.8],
        'Slovakia' => [48.1, 17.1], 'Slovenia' => [46.1, 14.5], 'South Africa' => [-26.2, 28.0], 'South Korea' => [37.6, 127.0],
        'Spain' => [40.4, -3.7], 'Sri Lanka' => [6.9, 79.9], 'Sweden' => [59.3, 18.1], 'Switzerland' => [46.9, 7.9],
        'Taiwan' => [25.0, 121.6], 'Thailand' => [13.8, 100.5], 'Turkey' => [39.9, 32.9], 'United Arab Emirates' => [25.2, 55.3],
        'United Kingdom' => [52.5, -1.5], 'United States' => [39.5, -98.4], 'Uzbekistan' => [41.3, 69.3], 'Vietnam' => [21.0, 105.8],
    ];

    /** Other spellings people type => the name used above. */
    public const ALIASES = [
        'usa' => 'United States', 'us' => 'United States', 'united states of america' => 'United States', 'america' => 'United States',
        'uk' => 'United Kingdom', 'england' => 'United Kingdom', 'scotland' => 'United Kingdom', 'wales' => 'United Kingdom', 'great britain' => 'United Kingdom',
        'uae' => 'United Arab Emirates', 'korea' => 'South Korea', 'republic of korea' => 'South Korea', 'czechia' => 'Czech Republic',
        'türkiye' => 'Turkey', 'turkiye' => 'Turkey', 'ksa' => 'Saudi Arabia', 'bd' => 'Bangladesh', 'holland' => 'Netherlands',
    ];

    /** Bangladesh city/district => [lat, lng]. */
    public const BD_CITIES = [
        'dhaka' => [23.81, 90.41], 'sylhet' => [24.89, 91.87], 'chittagong' => [22.36, 91.78], 'chattogram' => [22.36, 91.78],
        'rajshahi' => [24.37, 88.60], 'khulna' => [22.85, 89.54], 'barisal' => [22.70, 90.37], 'barishal' => [22.70, 90.37],
        'rangpur' => [25.74, 89.25], 'mymensingh' => [24.75, 90.41], 'comilla' => [23.46, 91.18], 'cumilla' => [23.46, 91.18],
        'gazipur' => [24.00, 90.42], 'narayanganj' => [23.62, 90.50], 'savar' => [23.85, 90.26], "cox's bazar" => [21.43, 92.01],
        'coxs bazar' => [21.43, 92.01], 'bogra' => [24.85, 89.37], 'bogura' => [24.85, 89.37], 'jessore' => [23.17, 89.21],
        'jashore' => [23.17, 89.21], 'moulvibazar' => [24.48, 91.78], 'sreemangal' => [24.31, 91.73], 'srimangal' => [24.31, 91.73],
        'habiganj' => [24.38, 91.42], 'sunamganj' => [25.07, 91.40], 'noakhali' => [22.87, 91.10], 'feni' => [23.02, 91.40],
        'tangail' => [24.25, 89.92], 'dinajpur' => [25.63, 88.64], 'pabna' => [24.01, 89.24], 'kushtia' => [23.90, 89.12],
        'faridpur' => [23.61, 89.84], 'brahmanbaria' => [23.96, 91.11], 'jamalpur' => [24.92, 89.95], 'kishoreganj' => [24.44, 90.78],
        'netrokona' => [24.88, 90.73], 'chandpur' => [23.23, 90.67], 'gopalganj' => [23.01, 89.83], 'satkhira' => [22.72, 89.07],
    ];

    /** [lat, lng, label] for a member, or null if we can't place them. */
    public static function locate(?string $country, ?string $city): ?array
    {
        $c = trim((string) $country);
        if ($c === '') {
            return null;
        }
        $lc = mb_strtolower($c);
        $name = self::ALIASES[$lc] ?? null;
        if ($name === null) {
            foreach (array_keys(self::COUNTRIES) as $k) {
                if (mb_strtolower($k) === $lc) {
                    $name = $k;
                    break;
                }
            }
        }
        if ($name === null) {
            return null;
        }
        if ($name === 'Bangladesh') {
            $town = mb_strtolower(trim((string) $city));
            $town = trim(preg_replace('/\b(city|district|sadar)\b/u', '', $town) ?? $town);
            if (isset(self::BD_CITIES[$town])) {
                return [...self::BD_CITIES[$town], ucwords($town) . ', Bangladesh'];
            }
        }
        return [...self::COUNTRIES[$name], $name === 'Bangladesh' ? 'Bangladesh (city not given)' : $name];
    }
}
