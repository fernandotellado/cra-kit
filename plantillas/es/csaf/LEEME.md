# Aviso en formato CSAF

El artículo 14, apartado 8, pide informar a los usuarios «cuando proceda, en un formato estructurado y legible por máquina». CSAF 2.0 (estándar de OASIS) es el formato que usan los CERT europeos y el que aceptan sus herramientas.

`eje-2026-001.json` es un ejemplo completo para un plugin ficticio, validado con la biblioteca de validación del BSI (esquema, pruebas obligatorias y opcionales). Para usarlo:

1. Copia el archivo y renómbralo con tu identificador en minúsculas: `tumarca-2026-001.json`.
2. Cambia `document.tracking.id` por ese mismo identificador, y `publisher` por tus datos.
3. Ajusta `product_tree`: el rango afectado va como `product_version_range` (`vers:generic/>=2.0.0|<2.4.1`) y la versión corregida como `product_version`.
4. Reescribe los textos (`notes`, `remediations`, `threats`) con lo mismo que dices en el aviso a usuarios.
5. Si ya tienes CVE, añade `"cve": "CVE-AAAA-NNNNN"` dentro de la vulnerabilidad.
6. Cada vez que lo actualices, añade una entrada en `revision_history`, sube `version` y cambia `current_release_date`.
7. Valídalo antes de publicarlo, por ejemplo en [Secvisogram](https://secvisogram.github.io/), el editor del BSI.

Publícalo en tu web (por ejemplo, `https://tuweb.com/seguridad/csaf/2026/tumarca-2026-001.json`) y enlázalo desde la página del aviso.
