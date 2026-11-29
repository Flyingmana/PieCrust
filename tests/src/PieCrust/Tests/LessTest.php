<?php

namespace PieCrust\Tests;

use PieCrust\Baker\PieCrustBaker;
use PieCrust\Util\PathHelper;
use PieCrust\Mock\MockFileSystem;


class LessTest extends PieCrustTestCase
{
    public static function lessDataProvider()
    {
        return array(
            array(false, true),
            array(false, false),
            array(true, true)
        );
    }

    /**
     * @dataProvider lessDataProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('lessDataProvider')]
    public function testLess($usingJsTool, $useCache)
    {
        $fs = MockFileSystem::create(true, true)
            ->withTemplate('default', '{{content|raw}}')
            ->withAsset('screen.less', <<<EOD
@red: #ff0000;
.foo {
    background: @red;
    .bar {
        border: 1px;
    }
}
EOD
            );
        if ($usingJsTool)
        {
            // Mark test as incomplete if `lessc` is not availble in
            // the PATH.
            $temp = array();
            $returnCode = 0;
            //TODO: this may output stuff to `stderr`...
            @exec('lessc --help', $temp, $returnCode);
            if ($returnCode != 0)
            {
                $this->markTestIncomplete("`lessc` doesn't seem to be available. Skipping test.");
                return;
            }

            $fs->withConfig(array(
                'less' => array(
                    'use_lessc' => true
                )
            ));
        }

        $pc = $fs->getApp(array('cache' => $useCache));
        $baker = new PieCrustBaker($pc);
        $baker->bake();

        $this->assertEquals(<<<EOD
.foo {
  background: #ff0000;
}
.foo .bar {
  border: 1px;
}

EOD
            ,
            file_get_contents($fs->url('kitchen/_counter/screen.css'))
        );
    }

    public function testLessDivisionUsesLegacyMath()
    {
        $fs = MockFileSystem::create(true, true)
            ->withTemplate('default', '{{content|raw}}')
            ->withAsset('screen.less', '.foo { width: 8px / 2; }');

        $baker = new PieCrustBaker($fs->getApp());
        $baker->bake();

        $this->assertEquals(<<<EOD
.foo {
  width: 4px;
}

EOD
            ,
            file_get_contents($fs->url('kitchen/_counter/screen.css'))
        );
    }
}

