<?php

namespace PieCrust\Tests;

use PieCrust\PieCrust;
use PieCrust\Page\Assetor;
use PieCrust\Page\Page;
use PieCrust\Mock\MockFileSystem;


class AssetorTest extends PieCrustTestCase
{
    public static function assetorDataProvider()
    {
        return array(
            array(
                function () {
                    return MockFileSystem::create()
                        ->withPage('foo/bar');
                },
                array()
            ),
            array(
                function () {
                    return MockFileSystem::create()
                        ->withPage('foo/bar')
                        ->withPageAsset('foo/bar', 'one.txt', 'one');
                },
                array('one' => 'one')
            ),
            array(
                function () {
                    return MockFileSystem::create()
                        ->withPage('foo/bar')
                        ->withPageAsset('foo/bar', 'one.txt', 'one')
                        ->withPageAsset('foo/bar', 'two.txt', 'two');
                },
                array('one' => 'one', 'two' => 'two')
            )
        );
    }

    /**
     * @dataProvider assetorDataProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('assetorDataProvider')]
    public function testAssetor($fsCreator, $expectedAssets)
    {
        $fs = $fsCreator();
        $pc = $fs->getApp();
        $page = Page::createFromUri($pc, 'foo/bar', false);
        $assetor = new Assetor($page);
        foreach ($expectedAssets as $name => $contents)
        {
            $this->assertTrue(isset($assetor[$name]));
            $this->assertEquals(
                '/_content/pages/foo/bar-assets/' . $name . '.txt',
                $assetor[$name]);
        }
    }

    public function testMissingAsset()
    {
        $this->expectException('\PieCrust\PieCrustException');
        $fs = MockFileSystem::create()->withPage('foo/bar');
        $pc = new PieCrust(array('root' => $fs->getAppRoot()));
        $page = Page::createFromUri($pc, 'foo/bar', false);
        $assetor = new Assetor($page);
        $tmp = isset($assetor['blah']);
    }

    public function testSeveralAssetsWithSameFilename()
    {
        $this->expectException('\PieCrust\PieCrustException');
        $fs = MockFileSystem::create()
            ->withPage('foo/bar')
            ->withPageAsset('foo/bar', 'one.txt', 'one')
            ->withPageAsset('foo/bar', 'one.xml', 'another one');
        $pc = new PieCrust(array('root' => $fs->getAppRoot()));
        $page = Page::createFromUri($pc, 'foo/bar', false);
        $assetor = new Assetor($page);
        $tmp = $assetor['one'];
    }
}

