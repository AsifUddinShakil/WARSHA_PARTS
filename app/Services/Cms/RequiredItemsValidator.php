<?php

namespace App\Services\Cms;

class RequiredItemsValidator
{
    /** @param array<mixed> $requiredItems @param array<mixed> $data
     * @return list<string>
     */
    public function missing(array $requiredItems, array $data): array
    {
        $keys = array_is_list($requiredItems) ? $requiredItems : array_keys($requiredItems);

        return array_values(array_filter(
            $keys,
            fn (mixed $key): bool => is_string($key) && ! array_key_exists($key, $data)
        ));
    }
}
