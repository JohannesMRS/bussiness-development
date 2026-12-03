<?php

namespace App\Models;

use Database\Factories\SizeChartFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SizeChart extends Model
{
    /** @use HasFactory<SizeChartFactory> */
    use HasFactory;

    protected $fillable = [
        'headers',
        'rows',
    ];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'rows' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Parse the plain-text form input: one row per line, cells separated by commas, first line is the header.
     *
     * @return array{headers: list<string>, rows: list<list<string>>}|null
     */
    public static function parseText(?string $text): ?array
    {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/', (string) $text) ?: []),
            fn (string $line): bool => $line !== '',
        ));

        if (count($lines) < 2) {
            return null;
        }

        $cells = array_map(
            fn (string $line): array => array_map('trim', explode(',', $line)),
            $lines,
        );

        return ['headers' => array_shift($cells), 'rows' => $cells];
    }

    /**
     * True when the text parses to a header line plus at least one data row, all with the same number of cells.
     */
    public static function isValidText(string $text): bool
    {
        $chart = self::parseText($text);
        $columns = $chart === null ? 0 : count($chart['headers']);

        return $chart !== null && collect($chart['rows'])->every(fn (array $row): bool => count($row) === $columns);
    }

    public function toText(): string
    {
        return collect([$this->headers, ...$this->rows])
            ->map(fn (array $cells): string => implode(', ', $cells))
            ->implode("\n");
    }
}
