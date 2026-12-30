<?php

declare(strict_types=1);

namespace OpenColibri\Starter\Core\Tests\Unit\Util;

use Castor\Container;
use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\MediaStorage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

#[CoversClass(MediaStorage::class)]
final class MediaStorageTest extends TestCase
{
    private string $root;

    private Filesystem $filesystem;

    private App $app;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/castor-media-storage-' . uniqid('', true);
        $this->filesystem = new Filesystem();
        $this->filesystem->mkdir($this->root);
        $this->app = new App('app', $this->root);

        $container = (new \ReflectionClass(Container::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Container::class, 'fs'))->setValue($container, $this->filesystem);
        Container::set($container);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->root);
    }

    public function testEveryEnvironmentIsLocalByDefault(): void
    {
        static::assertSame([], MediaStorage::read($this->app));

        MediaStorage::refresh($this->app);

        static::assertFileDoesNotExist($this->file());
    }

    public function testItConfiguresOnlyTheEnvironmentsOnS3(): void
    {
        $this->write(['staging' => 's3', 'prod' => 's3']);

        static::assertSame(['staging', 'prod'], array_keys(MediaStorage::read($this->app)));
        static::assertSame(['when@staging', 'when@prod'], array_keys($this->configuration()));

        $prod = $this->configuration()['when@prod'];

        static::assertSame('@starter.media.image.storage', $prod['services']['sylius.storage']);
        static::assertSame('media/image', $prod['flysystem']['storages']['starter.media.image.storage']['options']['prefix']);
        static::assertSame('starter_media', $prod['liip_imagine']['data_loader']);
        static::assertSame('starter_media', $prod['liip_imagine']['cache']);
        static::assertSame(['global_prefix' => '%env(MEDIA_S3_PUBLIC_URL)%'], $prod['services']['starter.media.thumbnail_resolver']['arguments'][2]);
        static::assertTrue($prod['liip_imagine']['loaders']['sylius_image']['filesystem']['allow_unresolvable_data_roots']);
        static::assertArrayNotHasKey('joli_media', $prod);
    }

    public function testTheMediaPluginFollowsTheChoiceOnceInstalled(): void
    {
        $this->write(['prod' => 's3']);
        $this->filesystem->dumpFile($this->root . '/composer.lock', '{"packages": [{"name": "jolicode/media-bundle", "version": "v0.14.0"}]}');

        MediaStorage::refresh($this->app);

        $prod = $this->configuration()['when@prod'];
        $library = $prod['joli_media']['libraries']['default'];

        static::assertSame('starter.media.original.storage', $library['original']['flysystem']);
        static::assertTrue($library['original']['enable_serve_using_php']);
        static::assertSame('starter.media.variation.storage', $library['cache']['flysystem']);
        static::assertSame('media/original', $prod['flysystem']['storages']['starter.media.original.storage']['options']['prefix']);
        static::assertSame('media/cache', $prod['flysystem']['storages']['starter.media.variation.storage']['options']['prefix']);
        static::assertSame('starter_media', $prod['liip_imagine']['cache']);

        foreach ($prod['flysystem']['storages'] as $storage) {
            static::assertFalse($storage['retain_visibility']);
        }
    }

    public function testGoingBackToLocalRemovesTheConfiguration(): void
    {
        $this->write(['prod' => 's3']);
        $this->write([]);

        static::assertFileDoesNotExist($this->file());
        static::assertSame([], MediaStorage::read($this->app));
    }

    public function testItDeclaresTheMissingVariablesOnly(): void
    {
        $this->filesystem->dumpFile($this->root . '/.env', "APP_ENV=dev\nMEDIA_S3_BUCKET=mine\n");

        (new \ReflectionMethod(MediaStorage::class, 'declareVariables'))->invoke(null, $this->app);

        $env = (string) file_get_contents($this->root . '/.env');
        static::assertStringContainsString("MEDIA_S3_BUCKET=mine\n", $env);
        static::assertStringContainsString("MEDIA_S3_REGION=us-east-1\n", $env);
        static::assertStringContainsString("MEDIA_S3_PUBLIC_URL=\"\"\n", $env);
    }

    public function testNormalizeLeavesTheLocalEnvironmentsOut(): void
    {
        static::assertSame(['prod' => 's3', 'staging' => 's3'], MediaStorage::normalize(['staging' => 's3', 'dev' => 'local', 'prod' => 's3']));
    }

    /**
     * @param array<mixed> $storages
     */
    #[DataProvider('invalidStorages')]
    public function testNormalizeRejectsAnInvalidChoice(array $storages, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        MediaStorage::normalize($storages);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function invalidStorages(): iterable
    {
        yield 'an unknown storage' => [['prod' => 'ftp'], 'Invalid media storage for the "prod" environment'];
        yield 'no storage' => [['prod' => ''], 'Invalid media storage for the "prod" environment'];
        yield 'a list' => [['s3'], 'Invalid environment "0"'];
        yield 'a name that is not an environment' => [["prod:\n" => 's3'], 'Invalid environment'];
    }

    /**
     * @param array<string, string> $storages
     */
    private function write(array $storages): void
    {
        (new \ReflectionMethod(MediaStorage::class, 'write'))->invoke(null, $this->app, $storages);
    }

    private function file(): string
    {
        return $this->root . '/' . MediaStorage::FILE;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function configuration(): array
    {
        return Yaml::parseFile($this->file());
    }
}
