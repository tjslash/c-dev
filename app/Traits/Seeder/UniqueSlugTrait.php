<?php

namespace App\Traits\Seeder;

trait UniqueSlugTrait
{
    /**
     * @param  array<string, bool>  $usedSlugs
     */
    private function uniqueSlug(string $baseSlug, int $id, bool $isDuplicate, array &$usedSlugs): string
    {
        $suffix = $isDuplicate ? "-{$id}" : '';
        $slug = substr($baseSlug, 0, 255 - strlen($suffix)).$suffix;
        $attempt = 2;

        while (isset($usedSlugs[$slug])) {
            $suffix = "-{$id}-{$attempt}";
            $slug = substr($baseSlug, 0, 255 - strlen($suffix)).$suffix;
            $attempt++;
        }

        $usedSlugs[$slug] = true;

        return $slug;
    }
}
