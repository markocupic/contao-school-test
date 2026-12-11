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

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class MarkocupicContaoSchoolTestExtension extends Extension
{
    public function getAlias(): string
    {
        return Configuration::ROOT_KEY;
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        // Minutes until a published test is unpublished automatically, see Cron\UnpublishTestsCron
        $container->setParameter(Configuration::ROOT_KEY.'.unpublish_after', $config['unpublish_after']);

        // Language, subject, text and lifetime of the link of the evaluation mail, see Mail\EvaluationMailer;
        // pause between the mails of «Auswertung an alle senden», see Messenger\SendEvaluationMailsHandler
        foreach (['language', 'subject', 'text', 'link_lifetime', 'bulk_pause'] as $key) {
            $container->setParameter(Configuration::ROOT_KEY.'.evaluation_mail.'.$key, $config['evaluation_mail'][$key]);
        }

        (new YamlFileLoader($container, new FileLocator(__DIR__.'/../../config')))->load('services.yaml');
    }
}
