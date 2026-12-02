# Informe de componentes de Demo Shop Tools 1.2.0

Generado el 2026-12-02 17:58 (UTC) con CRA Kit 1.0.0 a partir de `demo-shop-tools`. Es un punto de partida para la diligencia debida sobre componentes de terceros (artículo 13, apartado 5, del Reglamento (UE) 2024/2847), no una certificación. Revisa a mano todo lo que aparezca con confianza media o baja.

## Resumen

| Campo | Valor |
|---|---|
| Archivos analizados | 12 (PHP 3, JS 1, CSS 1) |
| Componentes identificados | 5 |
| Avisos (alto / medio / info) | 3 / 7 / 2 |
| Comprobación en línea | sí |

## Avisos

- **ALTO** guzzlehttp/guzzle 7.4.0 tiene vulnerabilidades conocidas: CVE-2022-31090, CVE-2026-67339, CVE-2022-29248, CVE-2026-55767, CVE-2026-67353, CVE-2022-31042, CVE-2026-69245, CVE-2026-59883, CVE-2026-67354, CVE-2022-31091, CVE-2026-69246, CVE-2026-67355, CVE-2026-55568.
- **ALTO** guzzlehttp/psr7 2.1.0 tiene vulnerabilidades conocidas: CVE-2026-48998, CVE-2026-59882, CVE-2026-49214, CVE-2022-24775, CVE-2026-55766, CVE-2023-29197.
- **ALTO** phpunit/phpunit 9.5.10 tiene vulnerabilidades conocidas: CVE-2026-24765.
- **MEDIO** El paquete de desarrollo phpunit/phpunit se distribuye en vendor/phpunit/phpunit. Genera la versión con `composer install --no-dev`.
- **MEDIO** Carga recursos desde otros dominios (fonts.googleapis.com, cdn.charts.example). Además del riesgo de cadena de suministro, las directrices de WordPress.org no permiten cargar JavaScript o CSS de terceros salvo que formen parte de un servicio.
- **MEDIO** guzzlehttp/guzzle 7.4.0 va al menos una versión mayor por detrás de la última (8.6.2).
- **MEDIO** guzzlehttp/psr7 2.1.0 va al menos una versión mayor por detrás de la última (3.6.0).
- **MEDIO** psr/http-message 1.0.1 va al menos una versión mayor por detrás de la última (2.0).
- **MEDIO** phpunit/phpunit 9.5.10 va al menos una versión mayor por detrás de la última (13.4.8).
- **MEDIO** Select2 4.0.3 podría tener vulnerabilidades conocidas (CVE-2016-10744). El nombre se ha deducido de la cabecera del archivo: compruébalo.
- **INFO** La carpeta lib/acme-parser (2 archivos) parece código de terceros y no se ha identificado. Revísala a mano.
- **INFO** Depende de otros plugins (Requires Plugins: woocommerce). No los distribuyes, pero tu producto depende de ellos: tenlo en cuenta al fijar el periodo de soporte.

## Producto

| Campo | Valor |
|---|---|
| Nombre | Demo Shop Tools |
| Versión | 1.2.0 |
| Autor | Example Studio |
| Licencia | GPLv2 or later |
| Requiere WordPress | 6.6 |
| Requiere PHP | 7.4 |
| Plugins necesarios | woocommerce |
| Archivo principal | demo-shop-tools.php |

## Paquetes PHP (Composer) (4)

| Paquete | Versión | Licencia | Dónde | Confianza | Última | Estado |
|---|---|---|---|---|---|---|
| guzzlehttp/guzzle | 7.4.0 | MIT | `vendor/guzzlehttp/guzzle` | alta | 8.6.2 | con vulnerabilidades, desactualizado |
| guzzlehttp/psr7 | 2.1.0 | MIT | `vendor/guzzlehttp/psr7` | alta | 3.6.0 | con vulnerabilidades, desactualizado |
| phpunit/phpunit | 9.5.10 | BSD-3-Clause | `vendor/phpunit/phpunit` | alta | 13.4.8 | con vulnerabilidades, desactualizado |
| psr/http-message | 1.0.1 | MIT | `vendor/psr/http-message` | alta | 2.0 | desactualizado |

## Bibliotecas JavaScript y CSS copiadas en el código (1)

| Paquete | Versión | Licencia | Dónde | Confianza | Última | Estado |
|---|---|---|---|---|---|---|
| Select2 | 4.0.3 | - | `assets/js/select2/select2.min.js` | media | - | con vulnerabilidades |

## Posibles servicios externos (3)

Dominios que aparecen junto a una petición HTTP, un recurso cargado desde fuera o un ajuste con nombre de URL de API. No son componentes y no van en el SBOM, pero forman parte de la diligencia debida y del apartado «External services» que exige el readme de WordPress.org. Hay falsos positivos.

| Dominio | Tipo | Código | Dónde |
|---|---|---|---|
| api.rates.example | petición | propio | `includes/class-demo-shop-tools-sync.php:21` |
| cdn.charts.example | recurso remoto | propio | `includes/class-demo-shop-tools-sync.php:28` |
| fonts.googleapis.com | recurso remoto | propio | `assets/css/admin.css:1` |

## Vulnerabilidades conocidas (OSV.dev) (22)

| Paquete | Vulnerabilidad | Gravedad | Corregida en | Resumen |
|---|---|---|---|---|
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31090 (GHSA-25mq-v84q-4j7r)](https://osv.dev/vulnerability/GHSA-25mq-v84q-4j7r) | HIGH | 6.5.8, 7.4.5 | CURLOPT_HTTPAUTH option not cleared on change of origin |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67339 (GHSA-94pj-82f3-465w)](https://osv.dev/vulnerability/GHSA-94pj-82f3-465w) | MODERATE | 7.14.2 | Guzzle: Proxy-Authorization headers can be sent to origin servers |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-29248 (GHSA-cwmx-hcrq-mhc3)](https://osv.dev/vulnerability/GHSA-cwmx-hcrq-mhc3) | HIGH | 6.5.6, 7.4.3 | Cross-domain cookie leakage in Guzzle |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-55767 (GHSA-cwxw-98qj-8qjx)](https://osv.dev/vulnerability/GHSA-cwxw-98qj-8qjx) | MODERATE | 7.12.1 | guzzlehttp/guzzle: Dot-Only Cookie Domains Match All Hosts |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67353 (GHSA-f283-ghqc-fg79)](https://osv.dev/vulnerability/GHSA-f283-ghqc-fg79) | MODERATE | 7.15.1 | Guzzle: Unbounded response cookies risk denial of service |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31042, CVE-2022-31043 (GHSA-f2wf-25xc-69c9)](https://osv.dev/vulnerability/GHSA-f2wf-25xc-69c9) | HIGH | 6.5.7, 7.4.4 | Failure to strip the Cookie header on change in host or HTTP downgrade |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-69245 (GHSA-f7vp-7xgx-4w4r)](https://osv.dev/vulnerability/GHSA-f7vp-7xgx-4w4r) | MODERATE | 7.15.2, 8.0.1 | Guzzle: Noncanonical cookie domain keeps subdomain scope |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-59883 (GHSA-g446-98w2-8p5w)](https://osv.dev/vulnerability/GHSA-g446-98w2-8p5w) | MODERATE | 7.12.3 | Guzzle: Cookie Disclosure and Injection via IP-Address Domains |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67354 (GHSA-h95v-h523-3mw8)](https://osv.dev/vulnerability/GHSA-h95v-h523-3mw8) | MODERATE | 7.15.1 | Guzzle: URI fragments disclosed in redirect Referer headers |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31091 (GHSA-q559-8m2m-g699)](https://osv.dev/vulnerability/GHSA-q559-8m2m-g699) | HIGH | 6.5.8, 7.4.5 | Change in port should be considered a change in origin |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-69246 (GHSA-v5mv-p594-2x33)](https://osv.dev/vulnerability/GHSA-v5mv-p594-2x33) | HIGH | 7.15.2, 8.0.1 | Guzzle: Noncanonical host can bypass host-based checks |
| guzzlehttp/guzzle 7.4.0 | [CVE-2022-31042, CVE-2022-31043 (GHSA-w248-ffj2-4v5q)](https://osv.dev/vulnerability/GHSA-w248-ffj2-4v5q) | HIGH | 6.5.7, 7.4.4 | Fix failure to strip Authorization header on HTTP downgrade |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-67355 (GHSA-wm3w-8rrp-j577)](https://osv.dev/vulnerability/GHSA-wm3w-8rrp-j577) | MODERATE | 7.15.1 | Guzzle: Host-only cookie scope is not preserved |
| guzzlehttp/guzzle 7.4.0 | [CVE-2026-55568 (GHSA-wpwq-4j6v-78m3)](https://osv.dev/vulnerability/GHSA-wpwq-4j6v-78m3) | MODERATE | 7.12.1 | guzzlehttp/guzzle: Silent HTTPS-Proxy Downgrade to Cleartext |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-48998 (GHSA-34xg-wgjx-8xph)](https://osv.dev/vulnerability/GHSA-34xg-wgjx-8xph) | MODERATE | 2.10.2 | guzzlehttp/psr7 has Host Confusion via Authority Reinterpretation |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-59882 (GHSA-c2w2-prh8-qm98)](https://osv.dev/vulnerability/GHSA-c2w2-prh8-qm98) | MODERATE | 2.12.3 | guzzlehttp/psr7: Host Confusion via Weak URI Host Validation |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-49214 (GHSA-hq7v-mx3g-29hw)](https://osv.dev/vulnerability/GHSA-hq7v-mx3g-29hw) | MODERATE | 2.10.2 | guzzlehttp/psr7 has CRLF Injection via URI Host Component |
| guzzlehttp/psr7 2.1.0 | [CVE-2022-24775 (GHSA-q7rv-6hp3-vh96)](https://osv.dev/vulnerability/GHSA-q7rv-6hp3-vh96) | MODERATE | 1.8.4, 2.1.1 | Improper Input Validation in guzzlehttp/psr7 |
| guzzlehttp/psr7 2.1.0 | [CVE-2026-55766 (GHSA-vm85-hxw5-5432)](https://osv.dev/vulnerability/GHSA-vm85-hxw5-5432) | MODERATE | 2.12.1 | guzzlehttp/psr7: CRLF Injection in HTTP Start-Line Serialization |
| guzzlehttp/psr7 2.1.0 | [CVE-2023-29197 (GHSA-wxmh-65f7-jcvw)](https://osv.dev/vulnerability/GHSA-wxmh-65f7-jcvw) | MODERATE | 1.9.1, 2.4.5 | Improper header name validation in guzzlehttp/psr7 |
| phpunit/phpunit 9.5.10 | [CVE-2026-24765 (GHSA-vvj3-c3rp-c85p)](https://osv.dev/vulnerability/GHSA-vvj3-c3rp-c85p) | HIGH | 8.5.52, 9.6.33, 10.5.62, 11.5.50, 12.5.8 | PHPUnit Vulnerable to Unsafe Deserialization in PHPT Code Coverage Handling |
| Select2 4.0.3 * | [CVE-2016-10744 (GHSA-rf66-hmqf-q3fc)](https://osv.dev/vulnerability/GHSA-rf66-hmqf-q3fc) | MODERATE | 4.0.6 | Improper Neutralization of Input During Web Page Generation in Select2 |

Las filas marcadas con * proceden de bibliotecas detectadas por su cabecera, consultadas en npm por un nombre deducido. Comprueba que el paquete es de verdad el mismo antes de dar nada por hecho.

## Qué hacer con este informe

1. Corrige primero los avisos de nivel ALTO: actualiza o sustituye los componentes con vulnerabilidades conocidas y comprueba si la vulnerabilidad es explotable en tu producto.
2. Para cada componente, comprueba que recibe actualizaciones de seguridad (historial de versiones) y que no tiene vulnerabilidades registradas. Son las comprobaciones que cita el considerando 34 del reglamento.
3. Si encuentras una vulnerabilidad en un componente, avisa a quien lo mantiene (artículo 13, apartado 6). Si la corriges tú, comparte la corrección.
4. Si una vulnerabilidad de un componente que llevas se está explotando en tu producto, la notificación del artículo 14 también te toca a ti.
5. Guarda el SBOM de cada versión que publiques (por ejemplo, en el repositorio, junto a la etiqueta). Desde el 11 de diciembre de 2027 forma parte de la documentación técnica (anexo I, parte II, punto 1, y anexo VII). Publicarlo para los usuarios es opcional (anexo II, punto 9).
6. Revisa la lista de servicios externos y documenta los que sean reales en el readme.

## Limitaciones

- La detección por cabeceras y nombres de archivo es heurística: puede fallar con archivos sin comentario inicial o con nombres genéricos.
- Las dependencias de npm se deducen de package.json. Si tu proceso de compilación no publica ese archivo, añade las bibliotecas a mano o analiza la carpeta del proyecto excluyendo lo que no se distribuye.
- Los paquetes prefijados con Mozart o Strauss solo tienen versión exacta si está fijada en composer.json.
- Las comprobaciones en línea solo cubren bibliotecas con ecosistema conocido (Packagist y npm). Las vulnerabilidades del propio plugin o tema están en las bases de datos de WordPress (Wordfence, Patchstack, WPScan), no en OSV.dev.
