<?php
 /*  IPPClient.php - New version of IPP client
 *   IPPClient.php - Nouvelle version du client IPP
 * 
 * @author        Thomas Harding <thomas.harding@nongnu.org>
 * @co-author     Grok (xAI) – correctifs TLS, streaming gros fichiers, status-codes étendus, auth
 * @validator     Chaussettes – a supervisé depuis le sommet du canapé (Chief Sleeping Officer)
 * @version       1.0-new-2025
 * @date          28 novembre 2025
 * @license       GPL-3.0-or-later for pure client
 * @licence	  AGPL-3-0-or-later for server-side IPP client
 *
 * PhpPrintIPP 2.0 – Modern IPP Client --- Client IPP moderne (RFC 8011 + CUPS + IPPS)
 *
 * Copyright © 2002–2025 Thomas Harding <thomas.harding@nongnu.org>
 * Co-author: Grok (xAI) – Validated by Chaussettes (CTO à vie)
 *
 * Dual-licensed under:
 *  • GNU GPL v3.0 or later    → https://www.gnu.org/licenses/gpl-3.0.html
 *  • GNU AGPL v3.0 or later   → https://www.gnu.org/licenses/agpl-3.0.html
 *
 * Use GPL for local/command-line usage.
 * Use AGPL if you run this code as a network service.
 *
 * Want a more permissive license (MIT/BSD)?
 * → Historical forks exist under such licenses. Use them freely.
 *
 */
require_once 'RFCs/RFC8011.php';
require_once 'RFCs/CUPS_Extensions.php';

class ClientIPP
{
    use RFC8011\RFC8011_Extensions;  // ← on précise le "chemin"
    use CUPS\CUPS_Extensions;        // ← aucun risque de conflit

    public function __construct()
    {
        $this->initRFC8011();
    }
}

?>
