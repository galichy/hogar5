<?php
declare(strict_types=1);

namespace App\Modules\Legal;

/**
 * Aviso legal y privacidad de la web del producto (dominio principal).
 * Los datos del titular viven en .env, no en el repositorio. Mientras falte
 * alguno (la LSSI exige también el domicilio) las páginas no se publican.
 */
final class ProductLegal
{
    public const DOCS = ['aviso-legal' => 'legal.notice', 'privacidad' => 'legal.privacy'];
    public const UPDATED = '2026-12-27';

    /** @return array{name:string,nif:string,address:string,email:string}|null */
    public static function owner(): ?array
    {
        $o = [];
        foreach (['name', 'nif', 'address', 'email'] as $k) {
            $o[$k] = trim((string) env('LEGAL_OWNER_' . strtoupper($k), ''));
            if ($o[$k] === '') {
                return null;
            }
        }
        return $o;
    }

    /** @param array{name:string,nif:string,address:string,email:string} $o */
    public static function body(string $doc, array $o): string
    {
        $product = (string) env('PRODUCT_NAME', 'Hogar5');
        $domain = (string) env('APP_BASE_DOMAIN', 'hogar5.com');
        $id = "Titular: {$o['name']}\nNIF: {$o['nif']}\nDomicilio: {$o['address']}\nEmail: {$o['email']}";

        if ($doc === 'aviso-legal') {
            return <<<TXT
## Titular de la web
{$id}

## Objeto
Esta web informa sobre {$product}, una aplicación para guardar tickets, garantías, documentos e inventario del hogar, y permite acceder a ella. Este aviso regula el uso de {$domain}.

## Quién presta el servicio
Las corredurías, mediadores y empresas que ofrecen {$product} a sus clientes lo hacen desde su propio espacio, con sus propias condiciones de uso y su propia política de privacidad, que se muestran al crear la cuenta.

## Uso de la web
Te comprometes a usar la web de forma lícita, sin dañarla ni intentar acceder a datos de otras personas.

## Información orientativa
{$product} no es una aseguradora. Las fechas de garantía, las valoraciones y los avisos son orientativos y dependen de los datos que introduces. No sustituyen a las condiciones de tu póliza ni a la garantía legal del vendedor.

## Precios
Los precios de la web son informativos. Las condiciones de cualquier contratación se facilitan antes de contratar.

## Propiedad intelectual
Los textos, el diseño, el logotipo y el código de {$product} pertenecen a su titular o se usan con licencia. Los documentos y fotos que subes siguen siendo tuyos.

## Disponibilidad y responsabilidad
Trabajamos para que la web funcione correctamente, pero puede haber interrupciones por mantenimiento o por causas ajenas. Nada de este aviso limita los derechos que la ley reconoce a los consumidores.

## Legislación aplicable
Se aplica la legislación española. Si eres consumidor, puedes acudir a los juzgados de tu domicilio.
TXT;
        }
        return <<<TXT
## Responsable del tratamiento
{$id}

## A qué se aplica esta política
A la web {$domain} y a los mensajes que nos envías. Cuando usas la aplicación a través de una correduría, un mediador o una empresa, esa entidad es la responsable de los datos de tu cuenta y {$product} los trata por encargo suyo. En ese caso se aplica la política de privacidad que se te muestra al crear la cuenta.

## Qué datos tratamos y para qué
Contacto: si nos escribes, usamos tu email y lo que nos cuentes para responderte. La base legal es tu petición o, si es previa a un contrato, la aplicación de medidas precontractuales.

Seguridad: registramos datos técnicos, como la dirección IP y los intentos de acceso, para proteger la web y evitar abusos. La base legal es nuestro interés legítimo en mantenerla segura.

No vendemos tus datos, no hacemos publicidad con ellos y no tomamos decisiones automatizadas que te afecten legalmente.

## Cookies
Solo usamos cookies técnicas propias, que no necesitan consentimiento: «gh_sess» mantiene tu sesión (30 días) y «gh_lang» recuerda el idioma que eliges (1 año). No usamos cookies de análisis ni de publicidad.

## Quién puede acceder a los datos
Hostinger, que nos presta el alojamiento web y el correo electrónico, como encargado del tratamiento. También las autoridades, cuando la ley lo exija. Si algún proveedor tratara datos fuera del Espacio Económico Europeo, sería con las garantías que exige el RGPD.

## Cuánto tiempo los conservamos
Los mensajes, el tiempo necesario para atenderte y, después, durante los plazos en que pudieran surgir responsabilidades legales. Los registros técnicos, solo mientras sean necesarios para la seguridad de la web.

## Tus derechos
Puedes pedir el acceso, la rectificación, la supresión, la oposición, la limitación o la portabilidad de tus datos escribiendo a {$o['email']}. Si crees que no los hemos tratado bien, puedes reclamar ante la Agencia Española de Protección de Datos (www.aepd.es).
TXT;
    }
}
