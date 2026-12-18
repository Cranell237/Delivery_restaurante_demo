# Verificacion del despliegue endurecido (lista de cotejo U4 T1).
# Uso, desde la raiz del repositorio y con los contenedores levantados:
#
#   powershell -ExecutionPolicy Bypass -File scripts\verificar.ps1
#
# Crea un pedido de prueba y reinicia los contenedores (down / up) SIN borrar volumenes.
# No usa tildes a proposito: Windows PowerShell 5.1 las muestra mal sin BOM.

$ErrorActionPreference = 'Continue'
Set-Location (Join-Path $PSScriptRoot '..')
$puerto = ((Get-Content .env | Where-Object { $_ -match '^APP_PORT=' }) -replace '^APP_PORT=', '').Trim()
if (-not $puerto) { $puerto = '8080' }
$api = "http://localhost:$puerto/api"
$script:fallos = 0

function Show-Title($texto) { Write-Host "`n=== $texto ===" -ForegroundColor Cyan }
function Show-Result($ok, $texto) {
    if ($ok) { Write-Host "[SI] $texto" -ForegroundColor Green }
    else { Write-Host "[NO] $texto" -ForegroundColor Red; $script:fallos++ }
}
function Test-Port($numero) {
    $cliente = New-Object Net.Sockets.TcpClient
    try { return $cliente.ConnectAsync('127.0.0.1', $numero).Wait(1500) -and $cliente.Connected }
    catch { return $false } finally { $cliente.Dispose() }
}
function Invoke-Api($metodo, $ruta, $token, $cuerpo) {
    $cabeceras = @{ Accept = 'application/json' }
    if ($token) { $cabeceras.Authorization = "Bearer $token" }
    $opciones = @{ Method = $metodo; Uri = "$api$ruta"; Headers = $cabeceras; TimeoutSec = 30 }
    if ($cuerpo) { $opciones.Body = ($cuerpo | ConvertTo-Json -Depth 6); $opciones.ContentType = 'application/json' }
    Invoke-RestMethod @opciones
}
function Get-Token($correo) {
    (Invoke-Api POST '/login' $null @{ restaurant = 'pizzeria'; email = $correo; password = 'password' }).token
}
function Wait-Healthy($servicio) {
    foreach ($i in 1..60) {
        $id = docker compose ps -q $servicio
        if ($id -and (docker inspect $id --format '{{.State.Health.Status}}') -eq 'healthy') { return $true }
        Start-Sleep 2
    }
    return $false
}

Write-Host "Equipo: $env:COMPUTERNAME   Usuario: $env:USERNAME   Fecha: $(Get-Date -Format 'yyyy-MM-dd HH:mm')"
docker version --format 'Docker {{.Server.Version}}'
docker compose version

Show-Title '1. Estructura y secretos'
Show-Result (-not (git ls-files .env src/.env)) '.env no esta en Git'
Show-Result ([bool](git ls-files .env.example)) '.env.example si esta en Git'

Show-Title '3. Imagen'
docker image ls delivery-app:prod
docker compose exec -T app sh -c 'command -v composer || command -v git || command -v gcc || command -v npm' | Out-Null
Show-Result ($LASTEXITCODE -ne 0) 'Sin Composer, git, gcc ni npm en la imagen final'

Show-Title '4. Usuario sin privilegios'
foreach ($s in 'app', 'worker') {
    Write-Host "> docker compose exec $s whoami; id"
    $quien = docker compose exec -T $s whoami
    Write-Host $quien; docker compose exec -T $s id
    Show-Result ($quien -ne 'root') "$s no corre como root"
}
docker compose exec -T app touch /app/public/prueba
Show-Result ($LASTEXITCODE -ne 0) 'El codigo es de solo lectura'

Show-Title '5. Puertos cerrados y red interna'
Wait-Healthy 'app' | Out-Null
docker compose ps
foreach ($s in @(@('db', 5432), @('redis', 6379))) {
    $publicado = docker inspect (docker compose ps -q $s[0]) --format '{{range $p, $b := .NetworkSettings.Ports}}{{if $b}}publicado{{end}}{{end}}'
    Show-Result (-not $publicado) "$($s[0]) no publica el puerto $($s[1])"
    if (Test-Port $s[1]) { Write-Host "[!] localhost:$($s[1]) responde: lo usa OTRO programa de este equipo" -ForegroundColor Yellow }
    else { Write-Host "    localhost:$($s[1]) rechaza la conexion" }
}
Write-Host '> docker compose exec app getent hosts db redis'
docker compose exec -T app getent hosts db redis
Show-Result ($LASTEXITCODE -eq 0) 'La app resuelve db y redis por DNS interno'

Show-Title '7. Healthchecks'
foreach ($s in 'db', 'redis', 'app') { Show-Result (Wait-Healthy $s) "$s healthy" }

Show-Title '9. Flujo E2E por la API'
$cliente = Get-Token 'cliente@pizzeria.test'
$staff = Get-Token 'staff@pizzeria.test'
Show-Result ([bool]$cliente) 'POST /api/login devuelve un token'
$producto = (Invoke-Api GET '/productos' $cliente).data |
    Where-Object { -not ($_.modifier_groups | Where-Object { $_.min_select -gt 0 }) -and $null -eq $_.stock } |
    Sort-Object { [decimal]$_.price } -Descending | Select-Object -First 1
$pedido = (Invoke-Api POST '/pedidos' $cliente @{
    type = 'pickup'; payment_method = 'cash'; phone = '0991234567'
    items = @(@{ product_id = $producto.id; quantity = 4 })
}).data
Show-Result ([bool]$pedido.id) "POST /api/pedidos crea $($pedido.code) por $($pedido.total) ($($pedido.status))"
foreach ($estado in 'accepted', 'preparing', 'ready', 'delivered') {
    $r = (Invoke-Api PUT "/pedidos/$($pedido.id)/estado" $staff @{ status = $estado }).data
    Show-Result ($r.status -eq $estado) "PUT /api/pedidos/$($pedido.id)/estado -> $($r.status)"
}
Start-Sleep 4
Write-Host '> docker compose logs worker --tail 8'
docker compose logs worker --tail 8
$pdf = docker compose exec -T worker sh -c "ls -l storage/app/private/tenants/*/receipts/$($pedido.code).pdf"
Show-Result ([bool]$pdf) 'El worker genero el comprobante PDF (cola en Redis)'

Show-Title 'Consumo de recursos'
docker compose stats --no-stream

Show-Title '8. Reinicio automatico tras una caida'
foreach ($s in @(@('app', 'frankenphp'), @('worker', 'queue:work'))) {
    $id = docker compose ps -q $s[0]
    $antes = [int](docker inspect $id --format '{{.RestartCount}}')
    Write-Host "> docker compose exec $($s[0]) pkill -9 -f $($s[1])"
    docker compose exec -T $s[0] pkill -9 -f $s[1] 2>$null
    Start-Sleep 5
    $despues = [int](docker inspect $id --format '{{.RestartCount}}')
    $estado = docker inspect $id --format '{{.State.Status}}'
    Show-Result ($despues -gt $antes -and $estado -eq 'running') "$($s[0]): reinicios $antes -> $despues, estado $estado"
}
Show-Result (Wait-Healthy 'app') 'app vuelve a estar healthy'

Show-Title '6. Persistencia tras down / up'
Write-Host '> docker compose down; docker compose up -d'
docker compose --progress quiet down
docker compose --progress quiet up -d
Show-Result (Wait-Healthy 'app') 'El despliegue vuelve a levantar'
$r = (Invoke-Api GET "/pedidos/$($pedido.id)" $cliente).data
Show-Result ($r.code -eq $pedido.code -and $r.status -eq 'delivered') "El pedido $($pedido.code) sigue en PostgreSQL ($($r.status)) y el token sigue siendo valido"

Show-Title 'Resultado'
if ($script:fallos -eq 0) { Write-Host 'Todos los controles se cumplen.' -ForegroundColor Green }
else { Write-Host "$script:fallos control(es) no se cumplen: revisa las lineas [NO]." -ForegroundColor Red }
exit $script:fallos
