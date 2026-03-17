$ErrorActionPreference = 'Stop'
$env:PM2_HOME = 'C:\Users\pedro.levorato\.pm2'

$healthUrl = 'http://127.0.0.1:3009/up'
$pm2Cmd = 'C:\Users\pedro.levorato\AppData\Roaming\npm\pm2.cmd'
$appName = 'sistema-chamados-web'
$logFile = 'C:\Users\pedro.levorato\.pm2\logs\sistema-chamados-health.log'

while ($true) {
    try {
        $response = Invoke-WebRequest -UseBasicParsing -Uri $healthUrl -TimeoutSec 15
        if ($response.StatusCode -ne 200) {
            throw "Healthcheck retornou status $($response.StatusCode)"
        }
    } catch {
        $timestamp = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
        Add-Content -Path $logFile -Value "[$timestamp] healthcheck falhou: $($_.Exception.Message) - reiniciando PM2 app $appName"
        & $pm2Cmd restart $appName
    }

    Start-Sleep -Seconds 60
}
