# Backend LogiTrans

## Microservicios

Para iniciar los cinco microservicios al mismo tiempo desde Windows, ejecutar
`iniciar_microservicios.bat` ubicado en la raiz del proyecto.

Ejecutar cada servicio desde su directorio:

```powershell
php -S localhost:8081 -t ms-auth/public
php -S localhost:8082 -t ms-conductores/public
php -S localhost:8083 -t ms-vehiculos/public
php -S localhost:8084 -t ms-rutas/public
php -S localhost:8085 -t ms-viajes/public
```

Importar los archivos SQL correspondientes antes de iniciar los servicios.

## Endpoints principales

### ms-auth
- `POST /login`
- `POST /logout`
- `GET /session/validate`

### ms-conductores
- `GET /conductores`
- `GET /conductores/{id}`
- `POST /conductores`
- `PUT /conductores/{id}`
- `PATCH /conductores/{id}/estado`
- `DELETE /conductores/{id}`

### ms-vehiculos
- `GET /vehiculos`
- `GET /vehiculos/{id}/estado`
- `POST /vehiculos`
- `PUT /vehiculos/{id}`
- `PATCH /vehiculos/{id}/estado`
- `DELETE /vehiculos/{id}`

### ms-rutas
- `GET /rutas`
- `GET /rutas/{id}`
- `POST /rutas`
- `PUT /rutas/{id}`
- `DELETE /rutas/{id}`
- `GET /programaciones`
- `GET /programaciones/{id}`
- `POST /programaciones`
- `PUT /programaciones/{id}`
- `DELETE /programaciones/{id}`

### ms-viajes
- `GET /viajes`
- `GET /viajes/{id}/historial`
- `POST /viajes/{id}/iniciar`
- `PATCH /viajes/{id}/estado`
- `POST /viajes/{id}/novedades`
- `POST /viajes/{id}/finalizar`
