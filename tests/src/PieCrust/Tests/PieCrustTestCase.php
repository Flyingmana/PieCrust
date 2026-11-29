<?php

namespace PieCrust\Tests;

use PieCrust\Util\PathHelper;


class PieCrustTestCase extends \PHPUnit\Framework\TestCase
{
    protected function createPartialTestStub($className, array $methods, array $constructorArgs)
    {
        $builder = method_exists($this, 'getStubBuilder')
            ? $this->getStubBuilder($className)
            : $this->getMockBuilder($className);

        if (method_exists($builder, 'onlyMethods'))
            $builder->onlyMethods($methods);
        else
            $builder->setMethods($methods);

        $builder->setConstructorArgs($constructorArgs);
        return method_exists($builder, 'getStub')
            ? $builder->getStub()
            : $builder->getMock();
    }

    public static function tearDownAfterClass(): void
    {
        $mockDir = PIECRUST_UNITTESTS_MOCK_DIR;
        if (is_dir($mockDir))
        {
            // On Windows, it looks like the file-system is a bit "slow".
            // And by "slow", I mean "retarded".
            $tries = 3;
            while ($tries > 0)
            {
                try
                {
                    PathHelper::deleteDirectoryContents($mockDir);
                    rmdir($mockDir);
                    $tries = 0;
                }
                catch (\Exception $e)
                {
                    $tries--;
                }
            }
        }
    }
}

