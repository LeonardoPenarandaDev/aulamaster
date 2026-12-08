# Actualizar el servidor

Después de subir los cambios a GitHub (`git push`), actualizar el Docker así.

## 1. Entrar al servidor

```bash
ssh root@169.58.219.80
cd /root/aulamaster
```

## 2. Respaldo de la base de datos antes de migrar

```bash
docker compose exec app php artisan backup:run --only-db
```

Si falla, no sigas hasta revisar el error: es el respaldo por si una migración sale mal.

## 3. Bajar el código y reconstruir

```bash
git pull origin main
docker compose build
docker compose up -d
```

`up -d` recrea los tres contenedores que usan la imagen: `app` (la web), `queue` (correos y notificaciones) y `scheduler` (tareas programadas). Así toman el código nuevo. Al arrancar, cada contenedor vuelve a cachear la configuración, las rutas y los eventos.

## 4. Migrar la base de datos

```bash
docker compose exec app php artisan migrate --force
```

Las migraciones también crean los roles nuevos (por ejemplo, "titular").

## 5. Verificar

```bash
docker compose ps                                   # app, queue, scheduler y mysql en "Up"
docker compose exec app php artisan migrate:status  # ninguna migración en "Pending"
docker compose logs --tail=50 app                   # sin errores al arrancar
docker compose logs --tail=50 queue                 # el worker procesando trabajos
```

Luego entra a la plataforma y revisa el Dashboard y el portal de un estudiante (con "Ver como el estudiante").

## Si algo sale mal

```bash
git log --oneline -5           # ubica el commit anterior que funcionaba
git checkout <commit>          # vuelve a ese código
docker compose build && docker compose up -d
```

Si el problema fue una migración, restaura el respaldo del paso 2. Los respaldos quedan en `storage/app` del volumen `storage`.

---

## Después de desplegar las fases 8 a 14 (una sola vez)

Estas fases agregaron migraciones (se aplican en el paso 4) y opciones que hay que configurar desde la plataforma:

- **Programas (fase 12):** en Académico → Cursos, asignar el programa (Kids, Online, Joven y Adulto) a cada curso. Mientras no se asigne, el Dashboard cuenta a esos estudiantes como "Sin programa".
- **Políticas y manual (fase 9):** en Configuración, cargar los textos de las políticas (Habeas Data, cookies) y el manual del estudiante si aún no están.
- **Titulares (fase 13):** el acceso se da desde la ficha de cada estudiante, en la sección "Acceso del titular".
- **Uso de la plataforma (fase 12):** el último inicio de sesión se empieza a registrar desde este despliegue. Al principio casi todos los estudiantes aparecerán como "Nunca han ingresado".
- **Idioma (fase 14):** estudiantes, teachers y titulares verán el portal en inglés por defecto. Pueden cambiarlo a español desde su menú o su perfil. Las traducciones están en `lang/en.json`.
- **Tareas programadas:** el contenedor `scheduler` ya ejecuta el aviso semanal de inasistencias (lunes 7:30 a. m.). No hay que configurar nada más.
