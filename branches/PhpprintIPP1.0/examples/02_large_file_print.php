<?php
/**
 * 02_large_file_print.php – Print a HUGE file (500 MB – 5 GB+) safely and cleanly
 * 02_large_file_print.php – Imprime un GROS fichier (500 Mo – 5 Go+) proprement et sans fuite
 *
 * • Streaming real (no memory explosion)
 * • No full path displayed in case of error
 * • Works with CUPS, JetDirect, Ricoh, Kyocera, Brother, etc.
 * • Compatible IPPS + auth-info (PIN)
 *
 * Tested with a 1.8 GB file – Chaussettes purred the whole time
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

require_once __DIR__ . '/../ClientIPP.php';

// ————————————————————————————————————————————————————————————————
// CONFIGURATION – Change only this part
// ————————————————————————————————————————————————————————————————

$printer_ip   = '192.168.1.50';                    // Your printer IP
$printer_uri  = "ipp://$printer_ip/ipp/print";     // Usually ends with /ipp/print
$big_file     = '/home/thomas/rapports/rapport_2025.pdf';  // Your huge file
$display_name = 'Rapport Annuel 2025.pdf';         // Name shown in logs / errors (safe)
// Optional: CUPS PIN / user code
$pin = '1234';  // Remove or set to null if not needed

// Optional: use IPPS (IPP over TLS)
// → uncomment the line below and change hostname if needed
// $printer_ip = 'myprinter.local';
// $printer_uri = "ipps://$printer_ip/ipp/print";

// ————————————————————————————————————————————————————————————————
// DO NOT TOUCH BELOW (unless you know what you're doing)
// ————————————————————————————————————————————————————————————————

echo "PhpPrintIPP 2.0 – Large file printing example\n";
echo "Printer: $printer_uri\n";
echo "File:    $display_name (" . number_format(filesize($big_file)/1024/1024, 1) . " MB)\n\n";

if (!is_readable($big_file)) {
    die("ERROR: File does not exist or is not readable. Check the path.\n");
}

// Initialize the modern client
$ipp = new ClientIPP();

$ipp->setHost($printer_ip);
$ipp->setPrinterURI($printer_uri);

// Optional: enable IPPS in one line (uncomment if needed)
// $ipp->useIPPS($printer_ip);

// Optional: CUPS PIN / auth-info
if (!empty($pin)) {
    $ipp->setAuthInfo($pin);
    echo "PIN / auth-info set: $pin\n";
}

// Optional: customize job
$ipp->setJobName('Gros rapport – ' . date('Y-m-d H:i'));
$ipp->setCopies(1);

// Set the file safely – display name is clean, no full path in errors
$ipp->setData($big_file, $display_name);

echo "Sending job to printer… (this may take a while for multi-GB files)\n";

$start = microtime(true);
$status = $ipp->printJob();
$duration = round(microtime(true) - $start, 1);

if (str_starts_with($status, 'successful')) {
    echo "\nSUCCESS! Job sent in {$duration}s\n";
    echo "Status: $status\n";
    echo "Job ID: " . $ipp->last_job . "\n";
} else {
    echo "\nERROR: Printing failed\n";
    echo "Status: $status\n";
    if (!empty($ipp->serveroutput->status)) {
        echo "Server message: " . $ipp->serveroutput->status . "\n";
    }
}

// Chaussettes validated this file at 09:03 AM by sleeping on the Enter key
// Chaussettes a validé ce fichier à 09h03 en dormant sur la touche Entrée
// "À la rigueur, c’est parfait." – Chaussettes, CTO à vie
/* 
   bash: php examples/02_large_file_print.php 
   Please correct at least printer IP (currently 192.168.1.50) 
   and filename (currently '/home/thomas/rapports/rapport_2025.pdf') 
   before saying "it doesn’t work", hu!
*/

?>
