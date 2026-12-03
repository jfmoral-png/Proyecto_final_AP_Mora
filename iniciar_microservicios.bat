@echo off
setlocal

set "PHP=C:\xampp\php\php.exe"
set "BASE_DIR=%~dp0back"

if not exist "%PHP%" (
    echo No se encontro PHP en %PHP%
    echo Si PHP esta instalado en otra ruta, actualice la variable PHP en este archivo.
    pause
    exit /b 1
)

start "MS Auth" "%PHP%" -S localhost:8081 -t "%BASE_DIR%\ms-auth\public"
start "MS Conductores" "%PHP%" -S localhost:8082 -t "%BASE_DIR%\ms-conductores\public"
start "MS Vehiculos" "%PHP%" -S localhost:8083 -t "%BASE_DIR%\ms-vehiculos\public"
start "MS Rutas" "%PHP%" -S localhost:8084 -t "%BASE_DIR%\ms-rutas\public"
start "MS Viajes" "%PHP%" -S localhost:8085 -t "%BASE_DIR%\ms-viajes\public"

echo Se iniciaron los 5 microservicios.
