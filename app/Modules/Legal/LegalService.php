<?php
declare(strict_types=1);

namespace App\Modules\Legal;

use App\Core\Database;
use App\Core\I18n\Translator;
use App\Core\Tenant\Tenant;

/**
 * Textos legales de cada correduría. Formato de texto sencillo:
 * párrafos separados por una línea en blanco y títulos con "## ".
 * Se muestran escapados (nunca HTML del editor).
 */
final class LegalService
{
    public const DOCS = ['terms' => 'condiciones', 'privacy' => 'privacidad'];
    public const MAX_LENGTH = 60000;

    /** Texto para el idioma pedido, siguiendo la cadena de idiomas (va → ca → es). */
    public static function get(int $tenantId, string $doc, string $locale): ?array
    {
        foreach (Translator::chain($locale) as $loc) {
            $row = Database::one('SELECT * FROM tenant_legal_docs WHERE tenant_id = ? AND doc = ? AND locale = ?', [$tenantId, $doc, $loc]);
            if ($row) {
                return $row;
            }
        }
        // último recurso: el idioma por defecto del tenant o cualquiera
        return Database::one('SELECT * FROM tenant_legal_docs WHERE tenant_id = ? AND doc = ? ORDER BY locale = ? DESC LIMIT 1', [$tenantId, $doc, 'es']);
    }

    public static function save(int $tenantId, string $doc, string $locale, string $body, int $userId): void
    {
        $body = trim(str_replace("\r\n", "\n", $body));
        if ($body === '') {
            Database::exec('DELETE FROM tenant_legal_docs WHERE tenant_id = ? AND doc = ? AND locale = ?', [$tenantId, $doc, $locale]);
            return;
        }
        Database::exec(
            'INSERT INTO tenant_legal_docs (tenant_id, doc, locale, body, version, updated_by_user_id) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE body = VALUES(body), version = VALUES(version), updated_by_user_id = VALUES(updated_by_user_id)',
            [$tenantId, $doc, $locale, mb_substr($body, 0, self::MAX_LENGTH), date('Y-m-d'), $userId]
        );
    }

    /** @return list<array{type:'h'|'p', text:string}> */
    public static function blocks(string $body): array
    {
        $out = [];
        foreach (preg_split('/\n\s*\n/', trim($body)) ?: [] as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            if (str_starts_with($chunk, '## ')) {
                $lines = explode("\n", $chunk, 2);
                $out[] = ['type' => 'h', 'text' => trim(substr($lines[0], 3))];
                if (isset($lines[1]) && trim($lines[1]) !== '') {
                    $out[] = ['type' => 'p', 'text' => trim($lines[1])];
                }
            } else {
                $out[] = ['type' => 'p', 'text' => $chunk];
            }
        }
        return $out;
    }

    /**
     * Borrador de partida (en castellano) con los datos de la correduría.
     * Es solo una base: la correduría debe revisarlo con su asesoría legal.
     */
    public static function draft(Tenant $t, string $doc): string
    {
        $name = $t->legalName;
        $mail = $t->contactEmail ?: '[email de contacto]';
        if ($doc === 'privacy') {
            return <<<TXT
## Responsable del tratamiento
{$name} ("la correduría"). Contacto: {$mail}.

## Qué datos tratamos
Datos identificativos y de contacto, datos de la póliza, y la información que tú decides guardar en la aplicación: tickets y facturas, artículos del hogar, fotos y documentos.

## Para qué
Prestarte el servicio de gestión de garantías e inventario del hogar, avisarte de vencimientos y, si lo autorizas, permitir a tu mediador revisar tu inventario para ajustar tu seguro y tramitar siniestros.

## Base jurídica
La ejecución del servicio que solicitas y tu consentimiento, que puedes retirar en cualquier momento desde Ajustes sin que afecte a la licitud del tratamiento anterior.

## Encargados del tratamiento
Proveedores de alojamiento, correo electrónico y, en su caso, reconocimiento de texto (OCR) de tickets, con contrato de encargo conforme al art. 28 RGPD.

## Conservación
Mientras mantengas la cuenta. Al darte de baja los datos se eliminan salvo obligación legal de conservarlos.

## Tus derechos
Acceso, rectificación, supresión, oposición, limitación y portabilidad escribiendo a {$mail}. Puedes reclamar ante la Agencia Española de Protección de Datos (www.aepd.es).
TXT;
        }
        return <<<TXT
## Objeto
Estas condiciones regulan el uso de la aplicación de garantías e inventario del hogar que {$name} pone a disposición de sus clientes.

## Uso del servicio
El servicio es gratuito para los asegurados de la correduría. Eres responsable de la veracidad de los datos y documentos que subes.

## Valor informativo
Los importes, fechas de garantía y alertas son orientativos y se calculan con los datos que introduces. No sustituyen a las condiciones de tu póliza ni a la garantía legal del vendedor.

## Siniestros
Enviar una solicitud desde la aplicación no supone la apertura automática de un siniestro: tu mediador te contactará para tramitarlo con la aseguradora.

## Baja
Puedes dejar de usar el servicio y solicitar la eliminación de tus datos en cualquier momento escribiendo a {$mail}.
TXT;
    }
}
