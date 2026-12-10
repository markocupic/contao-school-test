<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/contao-school-test
 */

namespace Markocupic\ContaoSchoolTest\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public const ROOT_KEY = 'markocupic_contao_school_test';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ROOT_KEY);

        $treeBuilder->getRootNode()
            ->children()
                ->integerNode('unpublish_after')
                    ->info('Minutes after which a published test is unpublished automatically (cron job). 0 = never.')
                    ->min(0)
                    ->defaultValue(120)
                ->end()
                ->arrayNode('evaluation_mail')
                    ->info('Evaluation as a PDF by e-mail to the student (participation list of a test).')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('language')
                            ->info('Language of the mail and of the PDF: de, fr, it or en.')
                            ->values(['de', 'fr', 'it', 'en'])
                            ->defaultValue('de')
                        ->end()
                        ->scalarNode('subject')
                            ->info('Subject of the mail. Empty: built-in subject in the chosen language. Tokens: ##firstname##, ##lastname##, ##test##, ##subject##, ##class##, ##points##, ##max_points##, ##grade##, ##teacher##.')
                            ->defaultNull()
                        ->end()
                        ->scalarNode('text')
                            ->info('Text of the mail (plain text). Empty: built-in text in the chosen language. Same tokens as in the subject.')
                            ->defaultNull()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
