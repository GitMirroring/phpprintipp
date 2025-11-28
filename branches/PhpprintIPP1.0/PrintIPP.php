<?php
/**
 * PrintIPP.php – Classe principale legacy (compatible 2002-2025)
 * Main legacy class (compatible 2002-2025)
 *
 * @author        Thomas Harding <thomas.harding@nongnu.org>
 * @co-author     Grok (xAI) – intégration transport moderne opt-in
 * @validator     Chaussettes – Chief Sleeping Officer
 * @version       1.90-legacy-2025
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

require_once 'BasicIPP.php';
if (file_exists('HTTPClient.php')) require_once 'HTTPClient.php'; // Optionnel pour modern transport / Optional for modern transport

class PrintIPP extends BasicIPP
{
    // Activer le transport moderne ? / Enable modern transport?
    public $use_modern_transport = false;

    public function __construct()
    {
        parent::__construct();
    }

// Envoi de requête – proxy vers modern si activé / Request sending – proxy to modern if enabled
    public function sendRequest($data, $stream_handle = null)
    {
        if ($this->use_modern_transport && class_exists('IPPHttpClient')) {
            if (!$this->http) {
                $this->http = new IPPHttpClient($this->host, $this->port, $this->ssl, $this->username, $this->password);
            }
            return $this->http->send($data, $stream_handle);
        }
        // Sinon, ton ancien code socket intact / Else, your old socket code intact
        return parent::sendRequest($data);
    }

    // Exemples d'usage legacy préservés / Legacy usage examples preserved
    // $ipp = new PrintIPP(); $ipp->PrintJob("Hello World");
}
?>

