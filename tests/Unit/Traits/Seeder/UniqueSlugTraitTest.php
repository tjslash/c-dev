<?php

use App\Traits\Seeder\UniqueSlugTrait;

it('keeps unique slugs within the column limit after truncation and suffix collisions', function (): void {
    $generator = new class
    {
        use UniqueSlugTrait;

        /** @var array<string, bool> */
        private array $usedSlugs = [];

        public function generate(string $slug, int $id, bool $isDuplicate = false): string
        {
            return $this->uniqueSlug($slug, $id, $isDuplicate, $this->usedSlugs);
        }
    };

    $longSlug = str_repeat('a', 255);

    expect($generator->generate($longSlug.'first', 1))->toBe($longSlug)
        ->and($generator->generate($longSlug.'second', 2, true))->toBe(str_repeat('a', 253).'-2')
        ->and($generator->generate($longSlug.'third', 2, true))->toBe(str_repeat('a', 251).'-2-2')
        ->and($generator->generate('short', 3))->toBe('short');
});
