<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les photos des films et les médias des articles passent d'une liste de chemins à une liste de
 * {file, description} : la description sert de texte alternatif (photo) ou de titre du lien
 * (document PDF). Les fichiers déjà enregistrés gardent une description vide, à compléter.
 */
return new class() extends Migration
{
    /**
     * @var array<string, string>
     */
    private array $columns = ['films' => 'photos', 'articles' => 'medias'];

    public function up(): void
    {
        $this->convert(fn (mixed $item): array => is_array($item)
            ? $item
            : ['file' => $item, 'description' => null]);
    }

    public function down(): void
    {
        $this->convert(fn (mixed $item): mixed => is_array($item) ? ($item['file'] ?? null) : $item);
    }

    private function convert(Closure $convertItem): void
    {
        foreach ($this->columns as $table => $column) {
            DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])
                ->chunkById(200, function ($rows) use ($table, $column, $convertItem): void {
                    foreach ($rows as $row) {
                        $items = json_decode((string) $row->{$column}, true);

                        if (! is_array($items)) {
                            continue;
                        }

                        DB::table($table)->where('id', $row->id)->update([
                            $column => json_encode(array_values(array_filter(array_map($convertItem, $items))), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        ]);
                    }
                });
        }
    }
};
