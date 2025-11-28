<?php
declare(strict_types=1);

namespace PhpPrintIPP\Tests;

use PHPUnit\Framework\TestCase;

class EncodingTest extends TestCase
{
    public function testIntegerBuildNegative(): void
    {
        $client = new \PhpPrintIPP\ClientIPP();
        $reflector = new \ReflectionClass($client);
        $method = $reflector->getMethod('_integerBuild');
        $method->setAccessible(true);

        $this->assertSame(
            "\xff\xff\xff\xff", // -1 en big-endian signé
            $method->invoke($client, -1)
        );
    }
}
