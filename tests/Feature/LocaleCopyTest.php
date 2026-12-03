<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocaleCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_id_and_en_public_lang_files_have_identical_keys(): void
    {
        $id = array_keys(Arr::dot(require lang_path('id/public.php')));
        $en = array_keys(Arr::dot(require lang_path('en/public.php')));

        $this->assertSame([], array_values(array_diff($id, $en)), 'Keys missing in en/public.php');
        $this->assertSame([], array_values(array_diff($en, $id)), 'Keys missing in id/public.php');
    }

    public function test_lang_and_storefront_views_have_no_campus_terms(): void
    {
        $files = [
            ...File::glob(lang_path('*/*.php')),
            ...collect(['public', 'layouts', 'components', 'partials', 'auth', 'customer', 'errors'])
                ->flatMap(fn (string $dir): array => File::allFiles(resource_path("views/$dir")))
                ->map(fn ($file): string => $file->getPathname())
                ->all(),
        ];
        $hits = [];

        foreach ($files as $file) {
            // `bussiness_*` columns are intentional (docs/error.md #3); only the old brand name is banned.
            if (preg_match_all('/kampus|campus|mahasiswa|student|polmed|politeknik|polytechnic|hmps|bussiness development|business development|bizdev|program studi/i', File::get($file), $matches)) {
                $hits[] = str_replace(base_path().'/', '', $file).': '.implode(', ', array_unique($matches[0]));
            }
        }

        $this->assertSame([], $hits);
    }

    public function test_english_locale_shows_english_copy(): void
    {
        $this->withSession(['locale' => 'en'])->get(route('home'))->assertOk()->assertSee('Shop Now')->assertSee('lang="en"', false);
        $this->withSession(['locale' => 'en'])->get(route('about'))->assertOk()->assertSee('How shopping on URBANRA works');
    }

    public function test_about_page_explains_how_to_shop_and_how_to_open_a_store(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('id="cara-belanja"', false)
            ->assertSee('id="buka-toko"', false)
            ->assertSee('images/campaign/casualmodel-800.webp', false);
    }
}
