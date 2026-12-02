# Información de seguridad del producto (anexo II)

Desde el 11 de diciembre de 2027, cada producto tiene que ir acompañado de la información del anexo II, en papel o en formato electrónico, en un lenguaje fácil de entender, y seguir disponible durante al menos 10 años o el periodo de soporte, lo que sea más largo (artículo 13, apartado 18).

En un plugin o tema, lo más práctico es una sección en la página del producto y otra en el readme que enlace a ella. La tabla dice de dónde sale cada dato y la plantilla de abajo lo junta.

| Punto del anexo II | Qué pide | En un plugin o tema |
|---|---|---|
| 1 | Nombre o marca del fabricante, dirección postal, correo y web | Los datos de la empresa o del autónomo que lo vende |
| 2 | Punto único de contacto para vulnerabilidades y dónde está la política de divulgación | El correo de seguridad y la URL de la política |
| 3 | Nombre, tipo e información que identifique el producto | Nombre, slug, versión |
| 4 | Uso previsto, entorno de seguridad, funciones esenciales y propiedades de seguridad | Para qué sirve, versiones de WordPress y PHP compatibles, qué datos trata |
| 5 | Circunstancias de uso que puedan suponer riesgos importantes | Configuraciones que no recomiendas: registro abierto, roles con permisos de más, servidores sin HTTPS… |
| 6 | Dirección web de la declaración UE de conformidad, si procede | URL de la declaración |
| 7 | Tipo de soporte técnico de seguridad y fecha de fin del periodo de soporte | Ver más abajo |
| 8 | Instrucciones de instalación y uso seguro, efecto de los cambios, cómo instalar actualizaciones, desinstalación segura con borrado de datos, cómo desactivar las actualizaciones automáticas de seguridad, información para integradores | Puedes enlazar a la documentación |
| 9 | Dónde está el SBOM, si decides ponerlo a disposición de los usuarios | Opcional: URL del SBOM de cada versión |

## Plantilla

```markdown
## Información de seguridad

**Fabricante:** [Razón social], [dirección postal], [correo], [web].

**Contacto de seguridad:** [security@empresa.com]. Política de divulgación de vulnerabilidades: [URL].

**Producto:** [Nombre] ([slug]), versión [X.Y.Z].

**Uso previsto:** [Para qué sirve en una o dos frases.] Compatible con WordPress [versión mínima] o superior y PHP [versión mínima] o superior. [Qué datos trata: por ejemplo, guarda los envíos de formularios en la base de datos de tu web y no los envía a ningún servicio externo.]

**Usos que no recomendamos:** [Ejemplo: dar acceso al editor de formularios a usuarios en los que no confías o usarlo en webs sin HTTPS.]

**Declaración UE de conformidad:** [URL]

**Soporte de seguridad:** publicamos actualizaciones de seguridad gratuitas para esta versión hasta [mes y año]. [Qué incluye: correcciones de seguridad para la última versión publicada, que los usuarios pueden instalar sin coste.]

**Instrucciones de seguridad:**
- Instalación y configuración segura: [URL o pasos].
- Actualizaciones: se instalan desde Escritorio > Actualizaciones. [Si las activas por defecto: las actualizaciones automáticas están activadas, y para desactivarlas hay que pulsar «Desactivar las actualizaciones automáticas» en la pantalla de plugins.]
- Desinstalación: al borrar el plugin desde la pantalla de plugins se eliminan [opciones, tablas, archivos]. [Si conserva datos, dilo y explica cómo borrarlos.]
- [Si aplica: información para quien integra el producto en otro.]

**Lista de componentes (SBOM):** [Opcional: URL]
```

## El periodo de soporte

Lo que dice el reglamento (artículo 13, apartados 8 y 19):

- Al menos cinco años, salvo que el producto se vaya a usar durante menos tiempo. Si se espera que se use más, el periodo debe ser más largo.
- La fecha de fin, con mes y año como mínimo, tiene que verse de forma clara en el momento de la compra.
- Lo que tuviste en cuenta para fijarlo va en la documentación técnica.
- Si es técnicamente viable, hay que avisar al usuario cuando el soporte termine.

Durante ese periodo las actualizaciones de seguridad son gratuitas (anexo I, parte II, punto 8), y el artículo 13, apartado 10, permite dar soporte solo a la última versión siempre que los usuarios de las anteriores puedan actualizar sin coste.

Un caso que toca de lleno a los plugins de pago con licencia anual: en sus preguntas frecuentes sobre el reglamento (actualizadas el 4 de septiembre de 2026), los servicios de la Comisión explican que el software libre que solo se monetiza con una suscripción de soporte puede seguir usándose cuando el usuario deja de pagar, y que en ese caso el periodo de soporte equivale a la duración de la suscripción activa. Un plugin GPL que se vende con licencia anual de actualizaciones se parece mucho a ese ejemplo, pero no es exactamente ese ejemplo. Si es tu modelo, decide con tu abogado cómo lo aplicas y déjalo por escrito.

Texto para la página de compra:

> Soporte de seguridad: actualizaciones de seguridad gratuitas hasta [mes y año].

Si decides ligarlo a la licencia, la fecha que pongas tiene que ser la que de verdad vas a cumplir para quien compra ese día.
