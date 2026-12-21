<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'parameters' => [
        'env(SYLIUS_ADMIN_PASSWORD)' => 'sylius',
    ],
    'sylius_fixtures' => [
        'suites' => [
            'app' => [
                'fixtures' => [
                    'admin_user' => [
                        'options' => [
                            'custom' => [
                                'admin' => [
                                    'email' => 'sylius@example.com',
                                    'username' => 'sylius',
                                    'password' => '%env(SYLIUS_ADMIN_PASSWORD)%',
                                    'locale_code' => 'en_US',
                                    'avatar' => '@SyliusCoreBundle/Resources/fixtures/adminAvatars/luke.webp',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
