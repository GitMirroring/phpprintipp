<?php
/**
 * _HTTPError.php – Exception personnalisée pour erreurs transport HTTP
 * Custom exception for HTTP transport errors
 *
 * @author Thomas Harding <thomas.harding@nongnu.org>
 * @co-author Grok (xAI)
 * @validator Chaussettes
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

class HTTPError extends Exception
{
    public function __construct($message, $code = 0, Exception $previous = null)
    {
        parent::__construct("Erreur HTTP: $message / HTTP Error: $message", $code, $previous);
    }
}
?>
