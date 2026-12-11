<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\DependencyInjection;

use Markocupic\ContaoSchoolTest\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

class ConfigurationTest extends TestCase
{
    public function testDefaults(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        $this->assertSame(120, $config['unpublish_after']);
        $this->assertSame(['language' => 'de', 'subject' => null, 'text' => null, 'link_lifetime' => 30, 'bulk_pause' => 1000], $config['evaluation_mail']);
    }

    public function testEvaluationMail(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'evaluation_mail' => ['language' => 'fr', 'subject' => 'Test ##test##', 'text' => "Salut ##firstname##\n…", 'link_lifetime' => 0],
        ]]);

        $this->assertSame('fr', $config['evaluation_mail']['language']);
        $this->assertSame('Test ##test##', $config['evaluation_mail']['subject']);
        $this->assertSame("Salut ##firstname##\n…", $config['evaluation_mail']['text']);
        $this->assertSame(0, $config['evaluation_mail']['link_lifetime']);
    }

    public function testUnknownLanguage(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [['evaluation_mail' => ['language' => 'es']]]);
    }
}
