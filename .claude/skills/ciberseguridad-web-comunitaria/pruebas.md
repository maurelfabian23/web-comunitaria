# Recetas de pruebas de seguridad (curl)

Sirve el sitio (`/usr/bin/php8.3 -S 127.0.0.1:8080` con MariaDB activo, instalado con `install.php`). Cada "jar" es una sesión de navegador distinta.

```bash
BASE=http://127.0.0.1:8080/index.php
get()  { local j=$1; shift; curl -s -c /tmp/jar_$j -b /tmp/jar_$j "$@"; }
code() { curl -s -o /dev/null -w "%{http_code}" -c /tmp/jar_$1 -b /tmp/jar_$1 "$BASE?r=$2"; }
# Token CSRF de la sesión (cualquier página con formulario; el visitante lo tiene en /auth/login)
tok()  { get $1 "$BASE?r=auth/login" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() { local j=$1 r=$2; shift 2; local a=(); for kv in "$@"; do a+=(--data-urlencode "$kv"); done
         curl -s -o /dev/null -w "%{http_code}" -c /tmp/jar_$j -b /tmp/jar_$j -X POST "$BASE?r=$r" --data-urlencode "_csrf=$(tok $j)" "${a[@]}"; }
```

## 1. Matriz rol × ruta
Crea 4 sesiones (visitante, consultor, vocero, administrador) y recorre las rutas del módulo:
```bash
for r in alertas/index alertas/nuevo alertas/editar\&id=1 alertas/eliminar censo/index admin/usuarios; do
  echo "$r  visitante=$(code v $r) consultor=$(code c $r) vocero=$(code p $r) admin=$(code a $r)"
done
```
Esperado: rutas de gestión → visitante **302** (login), consultor **403**, vocero **200** (o 403 si es de administración). Las acciones que solo aceptan POST responden **405** a un GET.

## 2. CSRF
```bash
# Sin token → no debe tener efecto (redirige con aviso)
curl -s -o /dev/null -w "%{http_code}\n" -b /tmp/jar_p -X POST "$BASE?r=alertas/guardar" --data-urlencode "titulo=x" --data-urlencode "mensaje=x" --data-urlencode "nivel=Urgente"
# Token falso
curl -s -o /dev/null -w "%{http_code}\n" -b /tmp/jar_p -X POST "$BASE?r=alertas/guardar" --data-urlencode "_csrf=falso" --data-urlencode "titulo=x"
```
Comprueba en la base de datos que **no** se creó el registro.

## 3. XSS almacenado
```bash
post p alertas/guardar "titulo=<script>alert(1)</script>" "nivel=Urgente" "mensaje=\"><img src=x onerror=alert(2)>"
get v "$BASE?r=alertas/index" | grep -c '<script>alert'   # esperado 0
get v "$BASE?r=alertas/index" | grep -c '&lt;script&gt;'  # esperado ≥ 1
```

## 4. Inyección SQL y comodines
```bash
for q in "%27" "%27%20OR%201%3D1%20--" "%25%25" "1%3BDROP%20TABLE%20usuarios"; do
  echo "q=$q → $(code v "alertas/index&q=$q")"      # esperado 200 y sin errores SQL
done
code v "alertas/ver&id=abc"                           # esperado 404
```

## 5. Archivos maliciosos (módulo con subidas)
```bash
printf '<?php system($_GET["c"]); ?>' > /tmp/shell.pdf        # PHP disfrazado
printf '<html><script>alert(1)</script></html>' > /tmp/html.pdf
up() { curl -s -b /tmp/jar_p -X POST "$BASE?r=repositorio/documentoGuardar" --form-string "_csrf=$(tok p)" \
       --form-string "titulo=$1" --form-string "tipoDocumento=Otro" --form-string "publico=1" -F "archivo=@$2"; }
up Malo1 /tmp/shell.pdf | grep -c "Tipo de archivo no permitido"   # esperado 1
up Malo2 /tmp/html.pdf  | grep -c "Tipo de archivo no permitido"   # esperado 1
find storage/uploads -type f ! -name .gitkeep -newer /tmp/shell.pdf | wc -l   # esperado 0 (sin huérfanos)
```
Con Apache real: `curl -I http://host/storage/uploads/documentos/<archivo>` → **403**.

## 6. Autenticación
```bash
for i in 1 2 3 4 5; do post x auth/entrar "identificador=12345678" "clave=mala$i" >/dev/null; done
# 6.ª vez con la clave CORRECTA debe seguir bloqueada ("Demasiados intentos fallidos")
```
Compara el texto del error para un usuario inexistente y para uno existente con clave mala: **debe ser idéntico**.

## 7. Cabeceras y servidor
```bash
curl -sI "$BASE" | grep -iE "content-security-policy|x-frame-options|x-content-type-options|referrer-policy"
# Con Apache:
for p in /config/config.local.php /core/Controller.php /database/schema.sql /storage/backups/ /.htaccess; do
  printf "%s → " $p; curl -s -o /dev/null -w "%{http_code}\n" http://host$p
done   # todo 403/404
```

## 8. Navegador (Playwright)
- Consola sin errores de CSP; comprueba que `window.eval` falla (CSP activo).
- Un enlace a archivo sin `data-sin-boost` igual descarga (navegación normal) y se pide una sola vez.
- Después de iniciar sesión, "Salir" funciona (el token CSRF del encabezado se renovó).

## Limpieza
Elimina los datos de prueba, las sesiones `/tmp/jar_*` y cualquier archivo de `storage/uploads/` creado. **No** ejecutes estas pruebas contra un sitio en producción con datos reales.
