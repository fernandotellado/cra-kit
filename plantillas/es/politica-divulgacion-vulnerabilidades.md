# Política de divulgación de vulnerabilidades

Plantilla para la página de seguridad de tu web. Desde el 11 de diciembre de 2027 el reglamento exige tener y aplicar una política de divulgación coordinada (anexo I, parte II, punto 5), facilitar una dirección de contacto para que te avisen (punto 6) y un punto único de contacto que el usuario pueda identificar fácilmente (artículo 13, apartado 17). Antes de esa fecha no es obligatoria, pero sin ella los avisos llegan por donde no deben: un tema en el foro de soporte o un formulario de contacto que nadie revisa.

Ajusta los plazos a lo que de verdad puedas cumplir. Una política que promete respuesta en 24 horas y tarda una semana es peor que una que promete cinco días hábiles y los cumple.

---

## Seguridad de [EMPRESA]

Si has encontrado un fallo de seguridad en alguno de nuestros productos, gracias por avisarnos. Esta página explica cómo hacerlo y qué puedes esperar de nosotros.

### Qué productos cubre

- [Plugin 1] (todas las versiones con soporte: [enlace a la política de soporte])
- [Plugin 2]
- [Tema 1]

No cubre WordPress ni los plugins o temas de otros autores, aunque se usen junto a los nuestros. Si el fallo está en una biblioteca de terceros que incluimos, sí nos interesa: nos encargamos de avisar a quien la mantiene.

[Opcional: Tampoco cubre esta web ni nuestra infraestructura. / Esta web y nuestro servidor de actualizaciones también están incluidos.]

### Cómo avisarnos

- Correo: [security@empresa.com] [Opcional: clave PGP en URL]
- [Opcional: informe privado en GitHub, en la pestaña Security del repositorio.]
- [Opcional: también aceptamos avisos a través de Wordfence, Patchstack o WPScan.]

Cuéntanos:

- Producto y versión.
- Tipo de fallo y qué puede conseguir un atacante.
- Pasos para reproducirlo o una prueba de concepto.
- Si sabes que se está aprovechando, dínoslo en la primera línea. Cambia nuestras prioridades y nuestras obligaciones de notificación.

### Qué puedes esperar

- Acuse de recibo en un plazo de [3] días hábiles.
- Una primera valoración (si lo reproducimos y qué gravedad le damos) en [10] días hábiles.
- Que te mantengamos al tanto mientras preparamos la corrección.
- Coordinar contigo la publicación de los detalles. Por defecto, cuando haya versión corregida y como tarde a los [90] días del aviso. Si se está aprovechando, publicaremos antes un aviso para los usuarios.
- Tu nombre en el aviso y en el registro de cambios, si quieres.
- Solicitaremos un CVE cuando corresponda, directamente o a través de una CNA.

### Lo que te pedimos

- No publiques los detalles hasta que hayamos acordado la fecha.
- Prueba solo en instalaciones tuyas. No accedas a datos de terceros ni hagas pruebas que degraden el servicio de nadie.

### Recompensas

[No tenemos programa de recompensas económicas.] [O: Tenemos un programa de recompensas en URL.] No respondemos a peticiones de pago a cambio de información sobre supuestos fallos.

### Investigación de buena fe

[Opcional, revísalo con un abogado antes de publicarlo: Si cumples esta política, no emprenderemos acciones legales por tu investigación.]

Última revisión: [FECHA]

---

## security.txt

Publica también un archivo `security.txt` en `/.well-known/security.txt` (RFC 9116). `Contact` y `Expires` son obligatorios, y `Expires` no debería estar a más de un año vista:

```
Contact: mailto:security@example.com
Expires: 2027-12-31T23:00:00.000Z
Preferred-Languages: es, en
Policy: https://example.com/seguridad/
Canonical: https://example.com/.well-known/security.txt
```

Cómo crearlo en WordPress: https://ayudawp.com/security-txt/

## Dónde enlazarla

- En la página de cada producto y en el readme (anexo II, punto 2, desde diciembre de 2027).
- En `SECURITY.md` del repositorio, si lo tienes en GitHub.
- En el pie de tu web, junto a la política de privacidad.
