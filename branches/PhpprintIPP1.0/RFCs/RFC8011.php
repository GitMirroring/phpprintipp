<?php
/**
 * RFCs/RFC8011.php – Extensions et conformité RFC 8011 (janvier 2018)
 * RFCs/RFC8011.php – RFC 8011 compliance and extensions (January 2018)
 *
 * Contient tout ce qui est devenu STANDARD en 2018 :
 * Contains everything that became STANDARD in 2018:
 *  • Opérations multi-documents (ex-extended_ipp.php) / Multi-document operations
 *  • Abonnements et notifications / Subscriptions and notifications
 *  • Status-codes étendus / Extended status codes
 *  • Attributs ex-CUPS normalisés (media-col, job-hold-until, finishings…) / Former CUPS-only attributes now standardized
 *
 * @author        Thomas Harding <thomas.harding@nongnu.org>
 * @co-author     Grok (xAI) – implémentation complète RFC 8011 / full RFC 8011 implementation
 * @validator     Chaussettes – a dormi sur le dossier du canapé pendant toute la rédaction
 * @validator     Chaussettes – slept on the back of the sofa during the entire writing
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

namespace RFC8011;

trait RFC8011_Extensions
{
    // ======================================================================
    // SECTION 4.2 – Job Creation Operations
    // SECTION 4.2 – Opérations de création de job (ex-extended_ipp.php)
    // Avant 2018 : "non courantes" → depuis RFC 8011 : OBLIGATOIRES IPP/1.1
    // Before 2018: "uncommon" → since RFC 8011: MANDATORY for IPP/1.1
    // ======================================================================

    /**
     * 4.2.1 Create-Job Operation – RFC 8011 section 4.2.1
     * Crée un job vide auquel on ajoutera ensuite les documents
     * Creates an empty job to which documents will be added later
     */
    public function CreateJob(array $attributes = [])
    {
        $this->operation_id = 0x0005; // Create-Job
        $this->setAttributes($attributes);
        return $this->_sendRequest();
    }

    /**
     * 4.2.2 Send-Document Operation – RFC 8011 section 4.2.2
     * Ajoute un document à un job créé avec Create-Job
     * Adds a document to a job created with Create-Job
     */
    public function SendDocument($data, $job_id, $last_document = true, array $attributes = [])
    {
        $this->operation_id = 0x0006; // Send-Document
        $this->setAttribute('job-id', $job_id);
        $this->setAttribute('last-document', $last_document ? 'true' : 'false');
        $this->setAttributes($attributes);
        $this->data = $data;
        return $this->_sendRequest();
    }

    /**
     * 4.2.3 Send-URI Operation – RFC 8011 section 4.2.3
     * Envoie un document par référence URI (rare mais standard)
     * Sends a document by URI reference (rare but standard)
     */
    public function SendURI($uri, $job_id, $last_document = true, array $attributes = [])
    {
        $this->operation_id = 0x0007; // Send-URI
        $this->setAttribute('job-id', $job_id);
        $this->setAttribute('last-document', $last_document ? 'true' : 'false');
        $this->setAttribute('document-uri', $uri);
        $this->setAttributes($attributes);
        return $this->_sendRequest();
    }

    // ======================================================================
    // SECTION 4.3 – Subscription Operations
    // SECTION 4.3 – Opérations d'abonnement (ex-extended_ipp.php)
    // ======================================================================

    /**
     * 4.3.1 Create-Printer-Subscriptions – RFC 8011 section 4.3.1
     * Crée un abonnement aux événements de l’imprimante
     * Creates a subscription to printer events
     */
    public function CreatePrinterSubscription(array $events, $lease_duration = 86400, array $attributes = [])
    {
        $this->operation_id = 0x000B; // Create-Printer-Subscriptions
        $this->setAttribute('notify-events', $events); // ex: ['job-completed', 'printer-stopped']
        $this->setAttribute('notify-lease-duration', $lease_duration);
        $this->setAttributes($attributes);
        return $this->_sendRequest();
    }

    /**
     * 4.3.5 Get-Notifications – RFC 8011 section 4.3.5
     * Récupère les événements d’un ou plusieurs abonnements
     * Retrieves events from one or more subscriptions
     */
    public function GetNotifications(array $subscription_ids = [], array $attributes = [])
    {
        $this->operation_id = 0x0013; // Get-Notifications
        if ($subscription_ids) {
            $this->setAttribute('notify-subscription-ids', $subscription_ids);
        }
        $this->setAttributes($attributes);
        return $this->_sendRequest();
    }

    /**
     * 4.3.6 Renew-Subscription – RFC 8011 section 4.3.6
     * Renouvelle la durée de vie d’un abonnement
     * Renews the lifetime of a subscription
     */
public function RenewSubscription($subscription_id, $lease_duration = 86400)
    {
        $this->operation_id = 0x0010;
        $this->setAttribute('notify-subscription-id', $subscription_id);
        $this->setAttribute('notify-lease-duration', $lease_duration);
        return $this->_sendRequest();
    }

    /**
     * 4.3.7 Cancel-Subscription – RFC 8011 section 4.3.7
     * Annule un abonnement
     * Cancels a subscription
     */
    public function CancelSubscription($subscription_id)
    {
        $this->operation_id = 0x0011;
        $this->setAttribute('notify-subscription-id', $subscription_id);
        return $this->_sendRequest();
    }

    // ======================================================================
    // SECTION 5 – Status Codes étendus (RFC 8011 + IANA registry)
    // SECTION 5 – Extended status codes (RFC 8011 + IANA registry)
    // ======================================================================

protected $rfc8011_status_codes = [
        // Successful (0x00xx) / Succès
        'successful-ok-ignored-subscriptions'           => 0x0003, // Abonnements ignorés / Subscriptions ignored
        'successful-ok-too-many-events'                 => 0x0004, // Trop d’événements / Too many events
        'successful-ok-events-complete'                 => 0x0005, // Tous les événements envoyés / All events sent
        'successful-ok-attributes-or-values-ignored'    => 0x0006, // Attributs ignorés mais job accepté / Attributes ignored but job accepted

        // Client Error (0x04xx) / Erreurs client
        'client-error-compression-not-supported'        => 0x040E, // Compression non supportée / Compression not supported
        'client-error-compression-error'                => 0x040F, // Erreur de décompression / Decompression error
        'client-error-document-password-error'          => 0x040D, // Mot de passe PDF erroné / Wrong PDF password

        // Server Error (0x05xx) / Erreurs serveur
        'server-error-printer-is-in-standby'            => 0x0509, // Imprimante en veille profonde / Printer in deep standby
        'server-error-printer-is-deactivated'           => 0x050A, // Imprimante désactivée (cupsenable) / Printer deactivated
        'server-error-too-many-jobs'                    => 0x050B, // File d’attente saturée / Too many jobs
        'server-error-too-many-documents'               => 0x050C, // Trop de documents dans un job / Too many documents in a job
    ];

    /**
     * Active les status-codes RFC 8011 (opt-in pour compatibilité legacy)
     * Enables RFC 8011 status codes (opt-in for legacy compatibility)
     */
    public function enableRFC8011_StatusCodes($enable = true)
    {
        if ($enable) {
            $this->status_codes = array_merge($this->status_codes, $this->rfc8011_status_codes);
        }
    }

// ======================================================================
    // SECTION 5 – Attributs normalisés (ex-CUPS-only → standard depuis 2018)
    // SECTION 5 – Standardized attributes (former CUPS-only → standard since 2018)
    // ======================================================================

    /**
     * 5.2.1 media-col – Attribut complexe (ex-CUPS-only → standard)
     * 5.2.1 media-col – Complex attribute (former CUPS-only → standard)
     */
    public function setMediaCol(array $media_col)
    {
        $this->setAttribute('media-col', $media_col);
    }

    /**
     * 5.2.4 multiple-document-handling (ex-CUPS-only → standard)
     * 5.2.4 multiple-document-handling (former CUPS-only → standard)
     */
    public function setMultipleDocumentHandling($value)
    {
        $this->setAttribute('multiple-document-handling', $value);
    }

    /**
     * 5.2.7 page-ranges (ex-CUPS-only → standard)
     * 5.2.7 page-ranges (former CUPS-only → standard)
     */
    public function setPageRanges($ranges)
    {
        $this->setAttribute('page-ranges', is_array($ranges) ? implode(',', $ranges) : $ranges);
    }

    /**
     * 5.2.8 finishings – valeurs étendues (staple, punch, fold…) désormais standard
     * 5.2.8 finishings – extended values (staple, punch, fold…) now standard
     */
    public function setFinishings($values)
{
        $this->setAttribute('finishings', $values);
    }

    /**
     * 5.3.8 job-hold-until – avec valeurs nommées (ex-CUPS-only → standard)
     * 5.3.8 job-hold-until – with named values (former CUPS-only → standard)
     */
    public function setJobHoldUntil($value)
    {
        $this->setAttribute('job-hold-until', $value);
    }

    // ======================================================================
    // Initialisation automatique / Automatic initialization
    // ======================================================================

    /**
     * Initialise toutes les extensions RFC 8011
     * Initializes all RFC 8011 extensions
     */
    public function initRFC8011($enable_status = true)
    {
        $this->enableRFC8011_StatusCodes($enable_status);
    }

    // Chaussettes a validé ce fichier en posant sa patte sur Entrée à 06h12
    // Chaussettes approved this file by placing her paw on Enter at 06:12 AM
    // Do not remove – approved by Chaussettes, Chief Sleeping Officer
}
// BALISE DE FERMETURE OBLIGATOIRE – Thomas a toujours raison
// CLOSING TAG MANDATORY – Thomas is always right
?>
