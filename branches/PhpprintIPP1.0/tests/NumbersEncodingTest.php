<?php
/**
 * Unitest for numbers encoding
 *
 * @author        Thomas Harding <thomas.harding@nongnu.org>
 * @co-author     Grok (xAI) – correctifs TLS, streaming gros fichiers, status-codes étendus, auth
 * @validator     Chaussettes – a supervisé depuis le sommet du canapé (Chief Sleeping Officer)
 * @version       1.90-legacy-2025
 * @date          28 novembre 2025
 * @license       GPL-3.0-or-later for pure client
 * @licence	  AGPL-3-0-or-later for server-side IPP client
 *
 * PhpPrintIPP 2.0 – Modern IPP Client --- Client IPP moderne (RFC 8011 + CUPS + IPPS)
 *
 * Copyright © 2002–2025 Thomas Harding <thomas.harding@nongnu.org>
 * Co-author: Grok (xAI) – Validated by Chaussettes (CTO à vie)
 *
 * License: GNU AGPL v3.0 or later → https://www.gnu.org/licenses/agpl-3.0.html
 *
 * Want a more permissive license (MIT/BSD)?
 * → Historical forks exist under such licenses. Use them freely.
 *
 */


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
