# Aviso a quien mantiene un componente que usas

**Cuándo usarla:** al revisar las dependencias de tu plugin (por ejemplo, con el plugin CRA Kit) encuentras una vulnerabilidad en una biblioteca de terceros, sea de pago o de código abierto.

El artículo 13, apartado 6, obliga al fabricante a comunicarla a quien fabrica o mantiene el componente y, si la has corregido tú, a compartir el código o la documentación de la corrección.

Dos detalles que conviene tener claros:

- Si la vulnerabilidad del componente se está aprovechando en tu producto, la notificación del artículo 14 también te toca a ti, aunque el código no sea tuyo.
- Si existe pero en tu producto no se puede aprovechar (no usas esa función, por ejemplo), no hay obligación de notificar por la plataforma, pero sí de avisar a quien mantiene el componente.

## Por dónde avisar

Por orden de preferencia:

1. El canal que indique el propio proyecto: `SECURITY.md`, la pestaña Security de GitHub (informe privado de vulnerabilidades) o su `security.txt`.
2. El correo de seguridad o de contacto de quien lo mantiene.
3. Si no responde en un plazo razonable, una CNA o un CERT que coordine el caso. INCIBE-CERT coordina la gestión de vulnerabilidades en España.

Nunca en un issue público mientras no haya corrección.

## Mensaje

**Asunto:** Informe de seguridad: [TIPO DE FALLO] en [COMPONENTE] [VERSIÓN]

Hola:

Mantenemos [PRODUCTO], que incluye [COMPONENTE] [VERSIÓN]. Al revisarlo hemos encontrado un fallo de seguridad que creemos que os afecta.

- **Componente y versiones:** [COMPONENTE], probado en la [VERSIÓN]. [Si lo sabes: también en las anteriores desde la X.]
- **Tipo de fallo:** [por ejemplo, XSS en la opción …, deserialización de datos no confiables en …]
- **Impacto:** [qué puede conseguir un atacante y qué necesita para hacerlo]
- **Cómo reproducirlo:** [pasos o prueba de concepto mínima]
- **¿Se está aprovechando?** [Sí, con estas pruebas / No tenemos constancia]
- **Corrección propuesta:** [parche adjunto, enlace privado a un diff, o «no tenemos corrección»]

Nos gustaría coordinar la publicación: [propuesta, por ejemplo, publicar los detalles cuando haya versión corregida o, como tarde, a los 90 días]. Si preferís otro plazo, lo hablamos.

En [PRODUCTO] vamos a [mitigación propia mientras tanto: actualizar en cuanto publiquéis / aplicar el parche en nuestra copia / desactivar la función].

Gracias.

[FIRMA]
[Correo de contacto y, si lo usas, clave PGP]
