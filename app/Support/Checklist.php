<?php

namespace App\Support;

use InvalidArgumentException;
use LogicException;

/**
 * The audit checklist from config/checklist.php. Each category is mapped
 * to the body responsible for fixing it.
 */
final class Checklist
{
    /**
     * @param  array<string, array{name: string, channel: string}>  $bodies
     * @param  array<string, array{name: string, question: string, body: string}>  $categories
     */
    public function __construct(private array $bodies, private array $categories)
    {
        if ($bodies === [] || $categories === []) {
            throw new LogicException('The checklist needs at least one body and one category');
        }
        foreach ($categories as $id => $category) {
            if (! isset($bodies[$category['body']])) {
                throw new LogicException("Category '$id' points to unknown body '{$category['body']}'");
            }
        }
    }

    public static function fromConfig(array $config): self
    {
        return new self($config['bodies'] ?? [], $config['categories'] ?? []);
    }

    /** @return array<string, array{name: string, question: string, body: string}> */
    public function categories(): array
    {
        return $this->categories;
    }

    /**
     * The end-of-walk question for each category that has one.
     *
     * @return array<string, array{question: string, answers: array<int, string>}>
     */
    public function ratings(): array
    {
        return array_filter(array_map(fn (array $c) => $c['rating'] ?? null, $this->categories));
    }

    /** The wording of a rating answer for a category, or null if there is none. */
    public function ratingLabel(string $category, ?int $value): ?string
    {
        return $value === null ? null : ($this->categories[$category]['rating']['answers'][$value] ?? null);
    }

    /** @return array<string, array{name: string, channel: string}> */
    public function bodies(): array
    {
        return $this->bodies;
    }

    public function has(string $category): bool
    {
        return isset($this->categories[$category]);
    }

    public function category(string $id): array
    {
        return $this->categories[$id] ?? throw new InvalidArgumentException("Unknown category: $id");
    }

    public function bodyIdOf(string $category): string
    {
        return $this->category($category)['body'];
    }
}
