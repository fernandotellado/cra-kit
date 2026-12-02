# CRA Kit

Un plugin y plantillas gratuitos para quien desarrolla plugins y temas de WordPress, los vende en la Unión Europea y tiene que cumplir el Reglamento de Ciberresiliencia (Reglamento (UE) 2024/2847). Sin suscripciones de cumplimiento y sin crear cuentas.

[English version](README.md)

> No es asesoramiento jurídico. Antes de nada, comprueba si el reglamento te afecta y en qué papel con la [guía de la Comisión (C/2026/6013)](https://eur-lex.europa.eu/eli/C/2026/6013). La mayoría de plugins gratuitos que publica una persona física quedan fuera, y las empresas que publican plugins gratuitos sin monetizarlos son administradores de software de código abierto, con obligaciones mucho más ligeras.

## Qué incluye

| Qué | Para qué sirve | Referencia en el reglamento | Desde |
|---|---|---|---|
| `cra-kit/` (plugin) | SBOM (CycloneDX 1.6 y SPDX 2.3) e informe de diligencia debida de un plugin o tema, y calculadora de plazos del artículo 14 | Art. 13.5, 13.6 y 14, anexo I parte II punto 1 | Diligencia debida y plazos: ya. SBOM: 11-12-2027 |
| `plantillas/es/01` a `04` | Avisos a usuarios: explotación sin corrección, corrección disponible, incidente grave, cierre | Art. 14.8 | 11-09-2026 |
| `plantillas/es/05` | Aviso a quien mantiene un componente que usas | Art. 13.6 | Ya |
| `plantillas/es/csaf/` | Aviso legible por máquina (CSAF 2.0) | Art. 14.8, anexo I parte II punto 4 | 11-09-2026 |
| `plantillas/es/hoja-notificacion-srp.md` | Todos los campos de la plataforma de ENISA, con sus límites y cuándo son obligatorios | Art. 14 y 16 | 11-09-2026 |
| `plantillas/es/registro-del-incidente.md` | Registro del caso: hora de conocimiento, decisiones, plazos, avisos enviados | Art. 14 | 11-09-2026 |
| `plantillas/es/politica-divulgacion-vulnerabilidades.md` | Política de divulgación y `security.txt` | Anexo I parte II puntos 5 y 6, art. 13.17 | 11-12-2027 |
| `plantillas/es/informacion-seguridad-producto.md` | Información del anexo II para el readme y la página del producto, periodo de soporte | Art. 13.8, 13.18 y 13.19, anexo II | 11-12-2027 |
| `plantillas/es/declaracion-ue-conformidad.md` | Esqueleto de la declaración completa y de la simplificada | Anexos V y VI | 11-12-2027 |
| `plantillas/es/lista-comprobacion.md` | Qué hacer ya, en cada versión y antes de diciembre de 2027 | - | - |
| `snippets/aviso-escritorio.php` | Fragmento para tu propio plugin: aviso descartable en el escritorio tras una actualización de seguridad | Art. 14.8 | 11-09-2026 |
| `examples/github-actions/` | Flujos para generar el SBOM en cada versión y revisar los componentes en cada pull request | - | - |

Las versiones en inglés de todas las plantillas están en `templates/en/`.

## El plugin

Descarga `cra-kit.zip` de la [última versión publicada](https://github.com/fernandotellado/cra-kit/releases), súbelo en Plugins > Añadir nuevo plugin y entra en **Herramientas > CRA Kit**. Necesita WordPress 6.2 y PHP 7.4 o superiores.

Instálalo en tu web de desarrollo o de pruebas, no en las de tus clientes. Lee los archivos del plugin o tema que elijas, o del zip que subas, y no audita la web en la que está instalado: una web no es un producto a efectos del reglamento (párrafo 21 de la guía), y los plugins que tiene instalados son productos de otros.

### Relación de componentes (SBOM)

Elige un plugin o tema instalado, o sube el zip que distribuyes (mejor, si tu proceso de compilación deja fuera los archivos de desarrollo), y marca qué quieres: CycloneDX, SPDX y el informe de diligencia debida en español o en inglés. El informe se muestra en pantalla y todos los archivos se pueden descargar. El resultado se guarda una hora para el usuario que lo generó, y los zip subidos se descomprimen en una carpeta temporal que se borra al terminar.

Qué detecta:

- Los paquetes de Composer que de verdad se distribuyen (`vendor/composer/installed.json`), con licencia, versión y árbol de dependencias. Avisa de los paquetes de desarrollo que se cuelan en la versión y de los que se instalan desde una rama en lugar de una versión etiquetada.
- Los paquetes prefijados con Mozart o Strauss. Composer ya no los lista y la mayoría de herramientas de SBOM no los ven. También avisa de las carpetas del directorio prefijado que no corresponden a ningún paquete declarado (casi siempre, dependencias de esos paquetes).
- Paquetes metidos en una carpeta `vendor` sin metadatos de Composer.
- Las dependencias de ejecución de npm, a partir de `package.json` y `package-lock.json`.
- Bibliotecas JavaScript y CSS copiadas en el código, por su cabecera (`/*! Select2 4.0.13 */`) o por el nombre del archivo, y la misma biblioteca repetida con dos versiones.
- Plugins incluidos (cualquier archivo con cabecera `Plugin Name` propia de otro autor) y el SDK de Freemius.
- Carpetas que parecen código de terceros y no se han identificado.
- Posibles servicios externos: dominios junto a una petición HTTP, recursos cargados desde otros dominios (scripts, estilos, Google Fonts en el CSS) y ajustes o constantes con nombre de URL de API. Viene bien para el apartado «External services» que exige el readme de WordPress.org.

La **comprobación en línea** viene desactivada. Si la marcas, el plugin envía nombres de paquete y versiones, y nada más, a OSV.dev (vulnerabilidades conocidas), Packagist y el registro de npm (última versión, paquetes abandonados u obsoletos). Las bibliotecas detectadas por su cabecera se buscan en npm por un nombre deducido y se marcan como tales. Las que solo aparecen en hojas de estilo no se buscan, porque los avisos de npm describen fallos de JavaScript.

En `examples/demo-shop-tools/` hay un plugin de mentira con problemas conocidos, y en `examples/output/` lo que genera CRA Kit con él.

### Plazos de notificación

Indica cuándo tuviste conocimiento de una vulnerabilidad aprovechada activamente o de un incidente grave y obtienes los plazos de la alerta temprana (24 h), la notificación (72 h) y el informe final, en UTC y en tu zona horaria. En una vulnerabilidad, el informe final vence 14 días después de que haya corrección o mitigación. En un incidente grave, un mes después de la notificación de las 72 horas.

### Desde la línea de comandos

El mismo archivo del plugin funciona sin WordPress, para la integración continua:

```
php cra-kit/cra-kit.php sbom mi-plugin/ --format=cyclonedx,spdx,md --online
php cra-kit/cra-kit.php sbom mi-plugin-1.4.0.zip --fail-on=high
php cra-kit/cra-kit.php deadlines "2026-12-05 14:30" --tz=Europe/Madrid
php cra-kit/cra-kit.php --help
```

Los flujos de `examples/github-actions/` lo usan para adjuntar el SBOM a cada versión publicada y para que falle una pull request si un componente distribuido tiene vulnerabilidades conocidas. Esa ejecución no toca WordPress: la entrada de línea de comandos solo funciona desde el PHP de consola, y el archivo se cierra si alguien lo pide por la web.

### Estándares y validación

La salida en CycloneDX y SPDX se valida con los esquemas oficiales (`cyclonedx-python-lib` y `spdx-tools`) en cada cambio, y los ejemplos CSAF con la biblioteca de validación del BSI (esquema, pruebas obligatorias y opcionales). Si ya usas [cyclonedx-php-composer](https://github.com/CycloneDX/cyclonedx-php-composer), [cyclonedx-npm](https://github.com/CycloneDX/cyclonedx-node-npm) o [Syft](https://github.com/anchore/syft), sigue con ellas. Eso sí, comprueba que el SBOM describe el paquete que distribuyes y no tu entorno de desarrollo: el complemento de Composer, por ejemplo, incluye las dependencias de desarrollo salvo que le digas que las deje fuera. CRA Kit añade lo propio de WordPress (paquetes prefijados, bibliotecas copiadas, plugins incluidos, servicios externos) y el informe de diligencia debida.

## Lo que ofrecen los plugins de cumplimiento y dónde está aquí

En el directorio de WordPress.org hay varios plugins que venden o regalan «cumplimiento del CRA». Esto es lo que suelen ofrecer y la alternativa en este kit:

| Lo que ofrecen | Aquí |
|---|---|
| SBOM en CycloneDX o SPDX | El plugin, con los dos formatos validados con los esquemas oficiales |
| Vigilancia de vulnerabilidades de las dependencias | La comprobación en línea del plugin y el flujo `sbom-check.yml`, cada semana y en cada pull request |
| Página de política de divulgación, formulario de avisos y `security.txt` | Plantilla de la política y del `security.txt`. El formulario no hace falta: basta con una dirección que alguien lea |
| Informes de cumplimiento en PDF | El informe en Markdown. Cualquier editor lo exporta a PDF |
| Generador de documentos y declaración de conformidad | Plantillas de avisos, política, información del anexo II y declaración |
| Registro de incidentes y control de plazos | `registro-del-incidente.md` y la calculadora de plazos del plugin |
| Historial de SBOM a prueba de manipulaciones | Guarda el SBOM de cada versión junto a su etiqueta en el repositorio, o adjúntalo a la versión con `sbom-release.yml`. Git ya te da el historial |
| Puntuación de cumplimiento | Fuera a propósito. Una puntuación no dice si cumples |
| Analizar los plugins instalados en tu web | Fuera también. Una web no es un producto a efectos del reglamento y los plugins que instalas son productos de otros |

## No es asesoramiento jurídico

Las plantillas y el plugin te ayudan a cumplir obligaciones que ya has identificado. No deciden por ti si el reglamento te afecta, qué papel tienes ni cómo resolver las zonas grises. Donde importe, consulta con un abogado.

## Licencia

Plugin, fragmento, pruebas y ejemplos: GPL-2.0-or-later, ver [LICENSE](LICENSE).

Plantillas (`templates/` y `plantillas/`): CC0 1.0, ver [LICENSE-templates](LICENSE-templates). Cópialas, cámbialas y ponles tu nombre. No hace falta citar la fuente.

## Soporte

¿Necesitas ayuda o tienes sugerencias?

- [Web oficial](https://servicios.ayudawp.com)
- [Incidencias en GitHub](https://github.com/fernandotellado/cra-kit/issues)
- [Canal de YouTube](https://www.youtube.com/AyudaWordPressES)
- [Documentación y tutoriales](https://ayudawp.com)

¿Te resulta útil? Dale una estrella al repositorio y compártelo.

## Sobre AyudaWP.com

Somos especialistas en plugins de seguridad, SEO, IA y optimización del rendimiento para WordPress. Creamos herramientas que resuelven problemas reales de quienes tienen una web WordPress, con los estándares de código y los requisitos de accesibilidad más exigentes.
