<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CountryPolicySeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('country_policies')) {
            return;
        }

        $now = now()->toDateTimeString();
        $rows = [];

        foreach ($this->isoCodes() as $code) {
            $nameEn = $this->displayName($code, 'en');
            $nameAr = $this->displayName($code, 'ar');

            $rows[] = [
                'code' => $code,
                'name_en' => $nameEn !== '' ? $nameEn : $code,
                'name_ar' => $nameAr !== '' ? $nameAr : null,
                'is_active' => in_array($code, ['SA', 'YE'], true),
                'updated_by' => 'seeder',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('country_policies')->upsert($chunk, ['code'], ['name_en', 'name_ar', 'updated_by', 'updated_at']);
        }
    }

    private function displayName(string $code, string $locale): string
    {
        if (class_exists(\Locale::class)) {
            try {
                $name = \Locale::getDisplayRegion('en_'.$code, $locale);
                if (is_string($name) && $name !== '' && $name !== $code) {
                    return $name;
                }
            } catch (\Throwable) {
                // fall through
            }
        }

        return $this->fallbackNames()[$code][$locale] ?? $code;
    }

    /**
     * ISO 3166-1 alpha-2 country codes.
     *
     * @return array<int, string>
     */
    private function isoCodes(): array
    {
        return [
            'AD', 'AE', 'AF', 'AG', 'AI', 'AL', 'AM', 'AO', 'AQ', 'AR', 'AS', 'AT', 'AU', 'AW', 'AX', 'AZ',
            'BA', 'BB', 'BD', 'BE', 'BF', 'BG', 'BH', 'BI', 'BJ', 'BL', 'BM', 'BN', 'BO', 'BQ', 'BR', 'BS',
            'BT', 'BV', 'BW', 'BY', 'BZ', 'CA', 'CC', 'CD', 'CF', 'CG', 'CH', 'CI', 'CK', 'CL', 'CM', 'CN',
            'CO', 'CR', 'CU', 'CV', 'CW', 'CX', 'CY', 'CZ', 'DE', 'DJ', 'DK', 'DM', 'DO', 'DZ', 'EC', 'EE',
            'EG', 'EH', 'ER', 'ES', 'ET', 'FI', 'FJ', 'FK', 'FM', 'FO', 'FR', 'GA', 'GB', 'GD', 'GE', 'GF',
            'GG', 'GH', 'GI', 'GL', 'GM', 'GN', 'GP', 'GQ', 'GR', 'GS', 'GT', 'GU', 'GW', 'GY', 'HK', 'HM',
            'HN', 'HR', 'HT', 'HU', 'ID', 'IE', 'IL', 'IM', 'IN', 'IO', 'IQ', 'IR', 'IS', 'IT', 'JE', 'JM',
            'JO', 'JP', 'KE', 'KG', 'KH', 'KI', 'KM', 'KN', 'KP', 'KR', 'KW', 'KY', 'KZ', 'LA', 'LB', 'LC',
            'LI', 'LK', 'LR', 'LS', 'LT', 'LU', 'LV', 'LY', 'MA', 'MC', 'MD', 'ME', 'MF', 'MG', 'MH', 'MK',
            'ML', 'MM', 'MN', 'MO', 'MP', 'MQ', 'MR', 'MS', 'MT', 'MU', 'MV', 'MW', 'MX', 'MY', 'MZ', 'NA',
            'NC', 'NE', 'NF', 'NG', 'NI', 'NL', 'NO', 'NP', 'NR', 'NU', 'NZ', 'OM', 'PA', 'PE', 'PF', 'PG',
            'PH', 'PK', 'PL', 'PM', 'PN', 'PR', 'PS', 'PT', 'PW', 'PY', 'QA', 'RE', 'RO', 'RS', 'RU', 'RW',
            'SA', 'SB', 'SC', 'SD', 'SE', 'SG', 'SH', 'SI', 'SJ', 'SK', 'SL', 'SM', 'SN', 'SO', 'SR', 'SS',
            'ST', 'SV', 'SX', 'SY', 'SZ', 'TC', 'TD', 'TF', 'TG', 'TH', 'TJ', 'TK', 'TL', 'TM', 'TN', 'TO',
            'TR', 'TT', 'TV', 'TW', 'TZ', 'UA', 'UG', 'UM', 'US', 'UY', 'UZ', 'VA', 'VC', 'VE', 'VG', 'VI',
            'VN', 'VU', 'WF', 'WS', 'YE', 'YT', 'ZA', 'ZM', 'ZW',
        ];
    }

    /**
     * Fallback names used only when the intl extension is unavailable.
     *
     * @return array<string, array<string, string>>
     */
    private function fallbackNames(): array
    {
        return [
            'SA' => ['en' => 'Saudi Arabia', 'ar' => 'المملكة العربية السعودية'],
            'YE' => ['en' => 'Yemen', 'ar' => 'اليمن'],
            'AE' => ['en' => 'United Arab Emirates', 'ar' => 'الإمارات العربية المتحدة'],
            'EG' => ['en' => 'Egypt', 'ar' => 'مصر'],
            'US' => ['en' => 'United States', 'ar' => 'الولايات المتحدة'],
        ];
    }
}
