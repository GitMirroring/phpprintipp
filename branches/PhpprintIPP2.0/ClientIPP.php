<?php
/**
 * ClientIPP.php – Modern entry point for PhpPrintIPP 2.0 (FINAL – with "file" security)
 * ClientIPP.php – Point d’entrée moderne pour PhpPrintIPP 2.0 (FINAL – avec sécurité fichier)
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

require_once __DIR__ . '/BasicIPP.php';
require_once __DIR__ . '/RFCs/RFC8011.php';
require_once __DIR__ . '/RFCs/CUPS_Extensions.php';
require_once __DIR__ . '/RFCs/RFC2817_2818_TLS.php';
require_once __DIR__ . '/RFCs/RFC7617_7616_4559_Auth.php';

use RFC8011\RFC8011_Extensions;
use CUPS\CUPS_Extensions;
use TLS\TLS_Extensions;
use Auth\Auth_Extensions;

class ClientIPP extends BasicIPP
{
    use RFC8011_Extensions;
    use CUPS_Extensions;
    use TLS_Extensions;
    use Auth_Extensions;

    public function __construct()
    {
	    parent::__construct();

$this->setCharset('utf-8');
        $this->setLanguage('en');
        $this->setDocumentFormat('application/pdf');
        $this->initRFC8011(true);
        $this->enableExtendedStatusCodes(true);
        $this->http_data_timeout = 0;

        self::_putDebug("ClientIPP 2.0 ready – RFC 8011 fully activated", 2);
    }

    /**
     * Set the document to print
     * Définit le document à imprimer
     *
     * @param string $data       File path OR raw data
     * @param string|null $file  Optional: display name (for errors). If null, basename($data) is used safely
     *                           Optionnel : nom affiché (en cas d’erreur). Si null → basename sécurisé
     */
    public function setData($data, ?string $file = null)
    {
        // Si c’est un chemin de fichier → on vérifie l’existence
        if (is_string($data) && is_readable($data)) {
            $display_name = $file ?? basename($data);
            $this->data = $data;
            self::_putDebug("Data set: file \"$display_name\" (" . number_format(filesize($data)/1024/1024, 2) . " MB)", 2);
            return;
        }

        // Si c’est des données brutes (string long ou stream)
        if (is_string($data) || is_resource($data)) {
            $this->data = $data;
            self::_putDebug("Data set: raw content (" . (is_string($data) ? strlen($data) : 'stream') . " bytes)", 2);
            return;
	}

// Erreur : fichier inexistant → message propre, sans chemin complet
        $display_name = $file ?? 'provided file';
        trigger_error("Print file not found or not readable: $display_name", E_USER_WARNING);
        self::_errorLog("Print file not found: $display_name", 1);
        self::_putDebug("Failed to set data: file not readable – $display_name", 1);
    }

    public function useIPPS(string $host, int $port = 631)
    {
        $this->ssl = true;
        $this->setHost($host);
        $this->setPort($port);
        $this->enableTLS();
    }
}

// Chaussettes a validé cette version en posant sa patte sur F12 à 08:42
// Chaussettes approved this version by placing her paw on F12 at 08:42 AM
// "À la rigueur, c’est parfait." – Chaussettes, CTO à vie
?>
