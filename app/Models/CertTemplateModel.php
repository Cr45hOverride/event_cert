<?php
declare(strict_types=1);

namespace App\Models;

class CertTemplateModel
{
    public const SETTING_KEY = 'cert_layout_json';

    public static function defaultLayout(): array
    {
        return [
            'background_image' => 'img/csm_kismec_sign.png',
            'background_enabled' => true,
            'border_enabled' => false,
            'border_color' => '#DAA520',
            'elements' => [
                [
                    'key' => 'logo_img',
                    'label' => 'KISMEC Logo (kismec.png)',
                    'type' => 'image',
                    'image_path' => 'img/kismec.png',
                    'enabled' => false,
                    'x' => 128.0,
                    'y' => 16.0,
                    'width' => 40.0,
                    'height' => 18.0,
                ],
                [
                    'key' => 'cert_heading',
                    'label' => 'Certificate Heading',
                    'type' => 'text',
                    'enabled' => false,
                    'x' => 15.0,
                    'y' => 40.0,
                    'width' => 267.0,
                    'font' => 'Times',
                    'style' => 'B',
                    'size' => 24,
                    'color' => '#0a2540',
                    'align' => 'C',
                    'uppercase' => true,
                ],
                [
                    'key' => 'cert_subheading',
                    'label' => 'Subheading',
                    'type' => 'text',
                    'enabled' => false,
                    'x' => 15.0,
                    'y' => 68.0,
                    'width' => 267.0,
                    'font' => 'Helvetica',
                    'style' => '',
                    'size' => 11,
                    'color' => '#475569',
                    'align' => 'C',
                    'uppercase' => false,
                ],
                [
                    'key' => 'participant_name',
                    'label' => 'Participant Name',
                    'type' => 'text',
                    'enabled' => true,
                    'x' => 15.0,
                    'y' => 84.0,
                    'width' => 267.0,
                    'font' => 'Times',
                    'style' => 'B',
                    'size' => 23,
                    'color' => '#DAA520',
                    'align' => 'C',
                    'uppercase' => true,
                ],
                [
                    'key' => 'ic_number',
                    'label' => 'Participant IC Number',
                    'type' => 'text',
                    'enabled' => true,
                    'x' => 15.0,
                    'y' => 95.0,
                    'width' => 267.0,
                    'font' => 'Helvetica',
                    'style' => '',
                    'size' => 11.5,
                    'color' => '#5A5A5A',
                    'align' => 'C',
                    'uppercase' => false,
                ],
                [
                    'key' => 'cert_body_text',
                    'label' => 'Body Text',
                    'type' => 'text',
                    'enabled' => true,
                    'x' => 15.0,
                    'y' => 107.0,
                    'width' => 267.0,
                    'font' => 'Helvetica',
                    'style' => 'I',
                    'size' => 11,
                    'color' => '#505050',
                    'align' => 'C',
                    'uppercase' => false,
                ],
                [
                    'key' => 'event_name',
                    'label' => 'Programme / Event Name',
                    'type' => 'text',
                    'enabled' => true,
                    'x' => 15.0,
                    'y' => 117.0,
                    'width' => 267.0,
                    'font' => 'Times',
                    'style' => 'B',
                    'size' => 18,
                    'color' => '#2C3E50',
                    'align' => 'C',
                    'uppercase' => true,
                ],
                [
                    'key' => 'event_meta',
                    'label' => 'Event Date & Location',
                    'type' => 'text',
                    'enabled' => true,
                    'x' => 15.0,
                    'y' => 128.0,
                    'width' => 267.0,
                    'font' => 'Helvetica',
                    'style' => '',
                    'size' => 11,
                    'color' => '#555555',
                    'align' => 'C',
                    'uppercase' => false,
                ],
                [
                    'key' => 'qr_code',
                    'label' => 'Verification QR Code',
                    'type' => 'qr',
                    'enabled' => true,
                    'x' => 20.0,
                    'y' => 158.0,
                    'width' => 26.0,
                    'height' => 26.0,
                ],
                [
                    'key' => 'cert_number',
                    'label' => 'Certificate Reference No',
                    'type' => 'text',
                    'enabled' => true,
                    'x' => 49.0,
                    'y' => 167.0,
                    'width' => 95.0,
                    'font' => 'Helvetica',
                    'style' => 'B',
                    'size' => 8.5,
                    'color' => '#2C3E50',
                    'align' => 'L',
                    'uppercase' => false,
                ],
                [
                    'key' => 'issued_date',
                    'label' => 'Issued Date',
                    'type' => 'text',
                    'enabled' => true,
                    'x' => 49.0,
                    'y' => 172.0,
                    'width' => 95.0,
                    'font' => 'Helvetica',
                    'style' => '',
                    'size' => 8,
                    'color' => '#666666',
                    'align' => 'L',
                    'uppercase' => false,
                ],
                [
                    'key' => 'signature_img',
                    'label' => 'Signature Image (signature.png)',
                    'type' => 'image',
                    'image_path' => 'img/signature.png',
                    'enabled' => false,
                    'x' => 205.0,
                    'y' => 152.0,
                    'width' => 42.0,
                    'height' => 18.0,
                ],
                [
                    'key' => 'signatory_name',
                    'label' => 'Authorized Signatory Name',
                    'type' => 'text',
                    'enabled' => false,
                    'x' => 190.0,
                    'y' => 172.0,
                    'width' => 75.0,
                    'font' => 'Helvetica',
                    'style' => 'B',
                    'size' => 9.5,
                    'color' => '#0a2540',
                    'align' => 'C',
                    'uppercase' => false,
                ],
                [
                    'key' => 'signatory_title',
                    'label' => 'Signatory Designation',
                    'type' => 'text',
                    'enabled' => false,
                    'x' => 190.0,
                    'y' => 177.0,
                    'width' => 75.0,
                    'font' => 'Helvetica',
                    'style' => '',
                    'size' => 8.5,
                    'color' => '#475569',
                    'align' => 'C',
                    'uppercase' => false,
                ],
            ],
        ];
    }

    public static function getLayout(): array
    {
        $raw = SettingModel::get(self::SETTING_KEY);
        $defaults = self::defaultLayout();
        if (empty($raw)) {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['elements'])) {
            return $defaults;
        }

        // Merge any newly added default elements if missing
        $byKey = [];
        foreach ($decoded['elements'] as $el) {
            if (!empty($el['key'])) {
                $byKey[$el['key']] = $el;
            }
        }
        $merged = [];
        foreach ($defaults['elements'] as $defEl) {
            $k = $defEl['key'];
            $merged[] = isset($byKey[$k]) ? array_merge($defEl, $byKey[$k]) : $defEl;
        }

        return [
            'background_image' => (string) ($decoded['background_image'] ?? $defaults['background_image']),
            'background_enabled' => (bool) ($decoded['background_enabled'] ?? $defaults['background_enabled']),
            'border_enabled' => (bool) ($decoded['border_enabled'] ?? $defaults['border_enabled']),
            'border_color' => (string) ($decoded['border_color'] ?? $defaults['border_color']),
            'elements' => $merged,
        ];
    }

    public static function saveLayout(array $layout): void
    {
        SettingModel::set(self::SETTING_KEY, json_encode($layout, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }

    public static function resetLayout(): void
    {
        SettingModel::set(self::SETTING_KEY, null);
    }
}
