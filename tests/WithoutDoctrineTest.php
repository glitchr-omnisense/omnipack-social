<?php

namespace Base\Social\Tests;

use Base\Admin\AdminBundle;
use Base\Database\Repository\Repositories;
use Base\Testing\PackageKernel;
use Base\Testing\WithoutPackages;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/social 3.0 requires no Doctrine package: Doctrine's namespaces made absent from the process
 * (Base\Testing\WithoutPackages), the bundle on the core alone and omnibridge/eloquent on SQLite
 * (Base\Testing\PackageKernel). Its entities are discovered, omnibridge:schema:create makes their tables, a template is
 * written and read back through its repository, and a target's form chooses it (SelectType, no EntityType).
 */
final class WithoutDoctrineTest extends TestCase
{
    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheBundleRunsWithoutDoctrine(): void
    {
        if (!class_exists(PackageKernel::class) || !class_exists('Omnibridge\\Eloquent\\Omnibase\\EloquentPersistence') || !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Needs omnisense/omnibase 7.2, omnibridge/eloquent and pdo_sqlite.');
        }
        ini_set('memory_limit', '1G');
        WithoutPackages::install(WithoutPackages::DOCTRINE);
        self::assertFalse(class_exists(\Doctrine\ORM\EntityManager::class));

        $kernel = new PackageKernel([AdminBundle::class, \Omnipost\Bridge\Symfony\OmnipostBundle::class, \Base\Social\SocialBundle::class], ['framework' => ['http_client' => true]], name: 'social-without-doctrine');
        $kernel->clean();
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->createSchema();
        } finally {
            ob_end_clean();
        }
        $container = $kernel->getContainer();
        self::assertSame('eloquent', $container->getParameter('base.persistence'));
        $pdo = $container->get('omnibridge.eloquent.connection')->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
        $unitOfWork = $container->get(\Base\Contract\UnitOfWork::class);
        $repositories = $container->get(Repositories::class);
        foreach (['social_media', 'social_post', 'social_post_target', 'social_template'] as $table) {
            self::assertContains($table, $tables, $table.' made by omnibridge:schema:create');
        }

        $template = (new \Base\Social\Entity\Template())->setName('Square');
        $unitOfWork->persist($template);
        $unitOfWork->flush();
        $unitOfWork->clear();
        self::assertSame('Square', $repositories->of(\Base\Social\Entity\Template::class)->findOneBy(['name' => 'Square'])?->getName());

        $form = $container->get('test.service_container')->get('form.factory')->create(\Base\Social\Form\TargetType::class, null, ['csrf_protection' => false]);
        self::assertSame(\Base\Field\Type\SelectType::class, $form->get('template')->getConfig()->getType()->getInnerType()::class);

        self::assertSame([], array_values(array_filter(get_declared_classes(), static fn (string $class): bool => str_starts_with($class, 'Doctrine\\ORM\\') || str_starts_with($class, 'Symfony\\Bridge\\Doctrine\\'))));
        $kernel->shutdown();
        $kernel->clean();
    }
}
