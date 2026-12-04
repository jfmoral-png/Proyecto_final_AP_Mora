# Proyecto_final_AP

## Requisitos

- PHP 8.0 o cualquier version posterior de PHP 8
- Composer

## Instalar dependencias

Desde la carpeta del proyecto, ejecuta `composer install` en cada microservicio:

```powershell
Get-ChildItem .\back -Directory |
    Where-Object { Test-Path (Join-Path $_.FullName 'composer.json') } |
    ForEach-Object {
        composer install --working-dir $_.FullName
    }
```

Luego inicia los microservicios con `iniciar_microservicios.bat`. Si PHP esta
instalado en una ruta distinta de `C:\xampp\php\php.exe`, actualiza la variable
`PHP` en ese archivo antes de ejecutarlo.