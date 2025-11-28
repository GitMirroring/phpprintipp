<?php

/**
 * 02_ipps_bigfile_200mo.php - simple test of use in ssl with localhost 
 *                           - simple test d'usage gros fichier en ssl avec localhost
 *
 *                             needs "gros_fichier.pdf" as a big file if you don't edit
 *                             a besoin de "gros_fichier.pdf" comme gros fichier si vous n'éditez pas
 *
 * Implémentation cliente IPP conforme RFC 2911 / IPP client implementation compliant with RFC 2911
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

require_once '../PrintIPP.php';
$ipp = new PrintIPP();
$ipp->ssl = true;
$ipp->use_modern_transport = true;
$handle = fopen('gros_fichier.pdf', 'rb');
$ipp->PrintJob("Gros PDF", null, $handle);  // Streaming activé
fclose($handle);

?>
