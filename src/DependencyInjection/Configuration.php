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
                    ->info('Evaluation by e-mail to the student: a personal link to the evaluation sheet (participation list of a test).')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->enumNode('language')
                            ->info('Language of the mail and of the evaluation page: de, fr, it or en.')
                            ->values(['de', 'fr', 'it', 'en'])
                            ->defaultValue('de')
                        ->end()
                        ->scalarNode('subject')
                            ->info('Subject of the mail. Empty: built-in subject in the chosen language. Tokens: ##firstname##, ##lastname##, ##test##, ##subject##, ##class##, ##points##, ##max_points##, ##grade##, ##teacher##, ##link##, ##valid_until##.')
                            ->defaultNull()
                        ->end()
                        ->scalarNode('text')
                            ->info('Text of the mail (plain text). Empty: built-in text in the chosen language. Same tokens as in the subject; without ##link## the link is added at the end.')
                            ->defaultNull()
                        ->end()
                        ->integerNode('link_lifetime')
                            ->info('Days the personal link in the mail is valid. 0 = no limit.')
                            ->min(0)
                            ->defaultValue(30)
                        ->end()
                        ->integerNode('bulk_pause')
                            ->info('«Auswertung an alle senden»: milliseconds between two mails (sent one by one in the background). 0 = no pause.')
                            ->min(0)
                            ->max(60000)
                            ->defaultValue(1000)
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
