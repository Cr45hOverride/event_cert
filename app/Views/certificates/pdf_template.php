<?php
/**
 * KISMEC Certificate PDF Template (Rendered by Dompdf)
 * ----------------------------------------------------
 * Available variables passed from App\Services\PdfService:
 *   $certificate       (array)  Database row: full_name, ic_number_normalized, event_name,
 *                               start_date, end_date, location, certificate_number, generated_at
 *   $logoDataUri       (string) Base64 data URI of public/img/kismec.png
 *   $signatureDataUri  (string) Base64 data URI of public/img/signature.png
 *   $heading           (string) Configurable in Admin -> System Settings
 *   $subheading        (string) Configurable in Admin -> System Settings
 *   $bodyText          (string) Configurable in Admin -> System Settings
 *   $signatoryName     (string) Configurable in Admin -> System Settings
 *   $signatoryTitle    (string) Configurable in Admin -> System Settings
 *   $borderColor       (string) Hex color for outer border & headings (System Settings)
 *   $accentColor       (string) Hex color for inner border & event title (System Settings)
 *
 * IMPORTANT:
 *   After modifying this file, click the "Regenerate" button on existing certificates
 *   in Admin -> Certificates (or delete cached PDFs in storage/certificates/) to see changes.
 */

use App\Helpers\Security;

// Format event date range (shows single date if start_date == end_date, else "start_date - end_date")
$formattedDate = Security::formatEventDateRange($certificate['start_date'] ?? '', $certificate['end_date'] ?? null);
$formattedIc = Security::formatIc($certificate['ic_number_normalized'] ?? $certificate['ic_number']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <style>
        /* =========================================================================
       1. PAGE SETUP (Must match $dompdf->setPaper('A4', 'landscape') in PdfService.php)
       A4 Landscape full dimensions: 297mm (width) x 210mm (height).
       With margin: 10mm on all sides, printable area is 277mm x 190mm.
       ========================================================================= */
        @page {
            margin: 10mm;
            /* Outer page margin; increase/decrease evenly */
            size: A4 landscape;
            /* Paper size and orientation */
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            /* DejaVu Sans supports UTF-8 characters in Dompdf */
            color: #1e293b;
            background: #ffffff;
        }

        /* Full-width container inside @page margins */
        .page-wrapper {
            width: 100%;
            box-sizing: border-box;
        }

        /* =========================================================================
       2. DECORATIVE BORDERS
       Keep .outer-border height <= 180mm so it never overflows onto Page 2.
       Keep .inner-border height ~14mm smaller than .outer-border to avoid overlap.
       ========================================================================= */
        .outer-border {
            border: 4px solid
                <?= Security::e($borderColor) ?>
            ;
            /* Thick outer frame */
            padding: 3mm;
            /* Gap between outer and inner borders */
            height: 170mm;
            /* Total outer frame height */
            box-sizing: border-box;
            position: relative;
        }

        .inner-border {
            border: 1.5px solid
                <?= Security::e($accentColor) ?>
            ;
            /* Thin inner accent frame */
            height: 156mm;
            /* Must be smaller than outer-border height minus padding */
            padding: 5mm 14mm;
            /* Inner content padding (top/bottom, left/right) */
            box-sizing: border-box;
            text-align: center;
            position: relative;
            /* Anchor for .footer-table absolute positioning */
        }

        /* =========================================================================
       3. HEADER: LOGO & CERTIFICATE TITLE
       ========================================================================= */
        .logo-box {
            margin-bottom: 3mm;
            /* Space below KISMEC logo */
        }

        .logo-box img {
            height: 16mm;
            /* Adjust logo height here (width scales proportionally) */
            width: auto;
        }

        .cert-heading {
            font-size: 21pt;
            /* Main certificate title size */
            font-weight: bold;
            letter-spacing: 2px;
            color:
                <?= Security::e($borderColor) ?>
            ;
            margin: 1mm 0 3mm;
            text-transform: uppercase;
        }

        .divider {
            width: 55mm;
            /* Decorative horizontal bar under title */
            height: 1mm;
            background:
                <?= Security::e($accentColor) ?>
            ;
            margin: 0 auto 4mm;
        }

        /* =========================================================================
       4. BODY: PARTICIPANT & EVENT DETAILS
       ========================================================================= */
        .subheading {
            font-size: 10.5pt;
            /* "This is to proudly certify that" */
            color: #475569;
            margin-bottom: 3mm;
        }

        .participant-name {
            font-size: 20pt;
            /* Participant full name size */
            font-weight: bold;
            color:
                <?= Security::e($borderColor) ?>
            ;
            margin: 1mm 0 2mm;
            text-transform: uppercase;
        }

        .participant-ic {
            font-size: 10.5pt;
            /* IC number below participant name */
            color: #334155;
            margin-bottom: 4mm;
            letter-spacing: 0.5px;
        }

        .body-text {
            font-size: 11pt;
            /* "has successfully participated in the programme" */
            color: #475569;
            margin-bottom: 3mm;
        }

        .event-name {
            font-size: 15pt;
            /* Event / programme title size */
            font-weight: bold;
            color:
                <?= Security::e($accentColor) ?>
            ;
            margin: 1mm 0 2mm;
        }

        .event-meta {
            font-size: 10.5pt;
            /* Event date and location */
            color: #334155;
            margin-bottom: 4mm;
        }

        /* =========================================================================
       5. FOOTER: CERTIFICATE REFERENCE (LEFT) & SIGNATURE (RIGHT)
       Uses normal flow (`margin-top`) for 100% predictable placement in Dompdf.
       Increase `margin-top` to move the footer lower; decrease to move it higher.
       ========================================================================= */
        .footer-table {
            width: 100%;
            margin-top: 20mm;
            /* Space between Event Date/Location and Footer (adjust higher/lower here) */
            border-collapse: collapse;
        }

        .footer-table td {
            vertical-align: bottom;
            width: 50%;
        }

        /* Left column: Certificate Reference & Issued Date */
        .ref-block {
            text-align: left;
            font-size: 8.5pt;
            color: #64748b;
            padding-left: 4mm;
        }

        .ref-num {
            font-weight: bold;
            color: #0f172a;
            font-size: 9.5pt;
        }

        /* Right column: Signature Image, Signatory Name & Designation */
        .sig-block {
            text-align: center;
            width: 72mm;
            margin: 0 4mm 0 auto;
            /* Align signature block to the right side */
        }

        .sig-img {
            height: 22mm;
            /* Adjust signature image height here */
            width: auto;
            margin-bottom: 1mm;
        }

        .sig-line {
            border-top: 1px solid #334155;
            /* Line above signatory name */
            padding-top: 1.5mm;
            font-size: 9.5pt;
            font-weight: bold;
            color:
                <?= Security::e($borderColor) ?>
            ;
        }

        .sig-title {
            font-size: 8.5pt;
            color: #475569;
        }
    </style>
</head>

<body>
    <div class="page-wrapper">
        <div class="outer-border">
            <div class="inner-border">

                <!-- Logo Section (public/img/kismec.png) -->
                <div class="logo-box">
                    <?php if (!empty($logoDataUri)): ?>
                        <img src="<?= $logoDataUri ?>" alt="KISMEC Logo">
                    <?php else: ?>
                        <div style="font-size:18pt;font-weight:bold;color:<?= Security::e($borderColor) ?>;">KISMEC</div>
                    <?php endif; ?>
                </div>

                <!-- Certificate Title & Divider -->
                <div class="cert-heading"><?= Security::e($heading) ?></div>
                <div class="divider"></div>

                <!-- Participant Details -->
                <div class="subheading"><?= Security::e($subheading) ?></div>
                <div class="participant-name"><?= Security::e($certificate['full_name']) ?></div>
                <div class="participant-ic">IC No: <?= Security::e($formattedIc) ?></div>

                <!-- Event Details -->
                <div class="body-text"><?= Security::e($bodyText) ?></div>
                <div class="event-name"><?= Security::e($certificate['event_name']) ?></div>
                <div class="event-meta">
                    held on <strong><?= Security::e($formattedDate) ?></strong>
                    <?php if (!empty($certificate['location'])): ?>
                        at <?= Security::e($certificate['location']) ?>
                    <?php endif; ?>
                </div>

                <!-- Footer: Reference Number (Left) & Signature (Right) -->
                <table class="footer-table">
                    <tr>
                        <td>
                            <div class="ref-block">
                                <div>Certificate Reference No:</div>
                                <div class="ref-num"><?= Security::e($certificate['certificate_number']) ?></div>
                                <div>Issued Date:
                                    <?= Security::e(date('d F Y', strtotime($certificate['generated_at'] ?? 'now'))) ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="sig-block">
                                <?php if (!empty($signatureDataUri)): ?>
                                    <img src="<?= $signatureDataUri ?>" alt="Authorized Signature" class="sig-img">
                                <?php else: ?>
                                    <div style="height:13mm;"></div>
                                <?php endif; ?>
                                <div class="sig-line"><?= Security::e($signatoryName) ?></div>
                                <div class="sig-title"><?= Security::e($signatoryTitle) ?></div>
                            </div>
                        </td>
                    </tr>
                </table>

            </div>
        </div>
    </div>
</body>

</html>