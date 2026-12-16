<?php

namespace FinnWiel\ShazzooMedia\Tests\Unit;

use Awcodes\Curator\CuratorServiceProvider;
use Filament\Support\SupportServiceProvider;
use FinnWiel\ShazzooMedia\ShazzooMediaServiceProvider;
use FinnWiel\ShazzooMedia\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Livewire\LivewireServiceProvider;

class CuratorTranslationsTest extends TestCase
{
    private string $langPath;

    protected function getPackageProviders($app)
    {
        return [
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            CuratorServiceProvider::class,
            ShazzooMediaServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $this->langPath = sys_get_temp_dir().'/shazzoo-media-lang-'.uniqid();

        File::ensureDirectoryExists($this->langPath.'/vendor/curator/nl');
        File::put(
            $this->langPath.'/vendor/curator/nl/tables.php',
            "<?php return ['actions' => ['toggle_table_grid' => 'Eigen tekst']];"
        );

        $app->useLangPath($this->langPath);
        $app['config']->set('app.locale', 'nl');
        $app['config']->set('app.fallback_locale', 'nl');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->langPath);

        parent::tearDown();
    }

    public function test_every_curator_key_has_a_dutch_translation()
    {
        $curatorLang = dirname((new \ReflectionClass(CuratorServiceProvider::class))->getFileName(), 2).'/resources/lang/en';

        foreach (File::files($curatorLang) as $file) {
            foreach (array_keys(Arr::dot(require $file->getPathname())) as $key) {
                $key = 'curator::'.$file->getBasename('.php').'.'.$key;

                $this->assertTrue(trans()->hasForLocale($key, 'nl'), "Missing Dutch translation for [{$key}].");
            }
        }

        $this->assertSame('Lijstweergave', __('curator::tables.actions.toggle_table_list'));
    }

    public function test_translations_from_the_app_take_precedence()
    {
        $this->assertSame('Eigen tekst', __('curator::tables.actions.toggle_table_grid'));
    }

    public function test_other_locales_keep_the_curator_translation()
    {
        $this->assertSame('List View', __('curator::tables.actions.toggle_table_list', [], 'en'));
    }
}
