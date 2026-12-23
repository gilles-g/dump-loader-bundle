<?php

declare(strict_types=1);

namespace DumpLoader\Demo;

use DumpLoader\DumpLoaderBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class DemoKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @return iterable<BundleInterface>
     */
    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new TwigBundle(), new DumpLoaderBundle()];
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__);
    }

    // The monitor kernel caches under var/cache/<env>: keep cache:clear away from it.
    public function getCacheDir(): string
    {
        return $this->getProjectDir().'/var/cache/app/'.$this->environment;
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => '%env(APP_SECRET)%',
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'csrf_protection' => true,
            'session' => ['handler_id' => null, 'save_path' => '%kernel.project_dir%/var/sessions'],
            'default_locale' => 'en',
        ]);

        $container->extension('dump_loader', [
            'source' => ['directory' => '%kernel.project_dir%/var/dumps'],
            'target_database' => ['dsn' => 'mysql://app:app@database:3306/shop_staging'],
            'mysql' => ['binary' => '%kernel.project_dir%/bin/mysql'],
            'after_load' => [
                'anonymize_customers' => [
                    'label' => 'Anonymize customers',
                    'description' => 'Rewrites names, emails and phone numbers.',
                    'enabled_by_default' => false,
                    'command' => ['app:anonymize-customers'],
                ],
            ],
        ]);

        $container->services()
            ->set(FakeMigrationsCommand::class)->tag('console.command')
            ->set(AnonymizeCustomersCommand::class)->tag('console.command')
        ;
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@DumpLoaderBundle/Resources/config/routes.php', 'php')->prefix('/dump-loader');
    }
}
