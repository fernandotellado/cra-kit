# Lista de comprobación para quien vende plugins o temas

No es asesoramiento jurídico. Primero decide si el reglamento te afecta y en qué papel con la [guía de la Comisión (C/2026/6013)](https://eur-lex.europa.eu/eli/C/2026/6013): fabricante, administrador de software de código abierto o fuera del reglamento.

## Ya (desde el 11 de septiembre de 2026)

- [ ] Sé qué soy con cada producto. Puedo ser fabricante de la versión de pago y administrador de código abierto de la gratuita.
- [ ] Tengo cuenta de EU Login con verificación en dos pasos y estoy dado de alta como representante en la plataforma de ENISA (`hoja-notificacion-srp.md`).
- [ ] Hay una segunda persona que puede notificar si yo no estoy, o sé quién lo hará por mí (y delegar no me quita la responsabilidad).
- [ ] Tengo un canal público para recibir avisos de vulnerabilidades: `security.txt` y una dirección de correo que se lee (`politica-divulgacion-vulnerabilidades.md`).
- [ ] Sé cómo me voy a enterar de que algo mío se está aprovechando: avisos de Wordfence, Patchstack y WPScan sobre mis productos, foros de soporte, correos de clientes.
- [ ] Tengo preparadas las plantillas de aviso a usuarios (01 a 04) con mis datos y mis canales.
- [ ] Tengo la lista de componentes de terceros de cada producto (con el plugin CRA Kit) y he revisado los avisos de nivel ALTO.
- [ ] Sé dónde está el registro del caso (`registro-del-incidente.md`) y quién lo rellena.

## En cada versión que publiques

- [ ] Genero el SBOM de la versión que distribuyo y lo guardo junto a la etiqueta.
- [ ] Reviso el informe de componentes: vulnerabilidades conocidas, paquetes abandonados, dependencias de desarrollo que se cuelan, recursos cargados desde fuera.
- [ ] Si encuentro una vulnerabilidad en un componente, aviso a quien lo mantiene (plantilla 05).
- [ ] Si la versión corrige un fallo de seguridad: registro de cambios con «Security», aviso de actualización en el readme y, si se estaba aprovechando, aviso a usuarios (plantilla 02).
- [ ] Reviso la seguridad del código antes de publicar.

## Antes del 11 de diciembre de 2027

- [ ] Política de divulgación coordinada publicada y aplicada (anexo I, parte II, puntos 5 y 6).
- [ ] Punto único de contacto identificable (artículo 13, apartado 17).
- [ ] Periodo de soporte decidido y justificado por escrito, con la fecha de fin visible al comprar (artículo 13, apartados 8 y 19).
- [ ] Revisado el modelo de licencias: las actualizaciones de seguridad son gratuitas durante el periodo de soporte.
- [ ] Actualizaciones de seguridad separadas de las de funcionalidad cuando sea viable.
- [ ] Información de seguridad del anexo II en el readme y en la página del producto (`informacion-seguridad-producto.md`).
- [ ] Evaluación de riesgos y requisitos esenciales del anexo I, parte I (seguridad desde el diseño, configuración segura por defecto, sin vulnerabilidades conocidas aprovechables).
- [ ] Documentación técnica del anexo VII, con el SBOM incluido.
- [ ] Evaluación de la conformidad, declaración UE de conformidad y marcado CE (`declaracion-ue-conformidad.md`).
- [ ] Comprobado si alguno de mis productos entra en el anexo III (gestores de contraseñas, antimalware, cortafuegos…) y qué procedimiento le toca.
