<?php

declare(strict_types=1);

namespace App\Fixture;

use Sylius\Bundle\CoreBundle\Fixture\TaxonFixture;
use Sylius\Bundle\FixturesBundle\Fixture\AbstractFixture;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The Sylius "taxon" fixture, accepting a null description: a dataset gives no collection description, and the
 * "taxon" fixture would otherwise write a Faker paragraph (lorem ipsum) on the taxon pages, in every locale.
 */
final class ImportTaxonFixture extends AbstractFixture
{
    private OptionsResolver $optionsResolver;

    public function __construct(
        #[Autowire(service: 'sylius.fixture.taxon')]
        private readonly TaxonFixture $taxonFixture,
    ) {
        $this->optionsResolver = (new OptionsResolver())
            ->setDefault('custom', [])
            ->setAllowedTypes('custom', 'array');
    }

    public function getName(): string
    {
        return 'import_taxon';
    }

    public function load(array $options): void
    {
        $options = $this->optionsResolver->resolve($options);

        if ([] === $options['custom']) {
            return;
        }

        $this->taxonFixture->load(['custom' => $options['custom']]);
    }

    protected function configureOptionsNode(ArrayNodeDefinition $optionsNode): void
    {
        $optionsNode
            ->children()
                ->arrayNode('custom')
                    ->ignoreExtraKeys(false)
                    ->prototype('array')
                        ->ignoreExtraKeys(false)
                    ->end()
                ->end()
            ->end()
        ;
    }
}
