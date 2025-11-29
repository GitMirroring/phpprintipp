
 * Phpprintipp 2.0 ARCHITECTURE (to translate in Englich please GROK)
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

################
English version
################

GROK REPLACE BY ARCH SCHEMATIC HERE

##################
Version Française
##################

phpprintipp2.0/
├── ClientIPP.php                ← namespace global, extends BasicIPP + use tous les traits
├── BasicIPP.php                 ← ton fichier legacy TEL QUEL (pour compatibilité absolue)
├── ClientHTTP.php               ← nouveau transport moderne (stream, TLS, etc.)
├── RFCs/
│   ├── RFC2910.php              ← encodage brut (_integerBuild, etc.)
│   ├── RFC2911.php              ← opérations de base + status-codes RFC 2911
│   ├── RFC8011.php              ← CreateJob, SendDocument, status-codes étendus (déjà fait)
│   └── CUPS_Extensions.php      ← auth-info, job-billing, etc. (déjà fait)
└── examples/
    └── 00_legacy_test.php       ← require 'BasicIPP.php'; new BasicIPP(); → marche
    └── 01_modern_test.php       ← require 'ClientIPP.php'; new ClientIPP(); → tout RFC8011


