$headers = @{
    Authorization = 'Bearer troque-este-token-local'
    'Content-Type' = 'application/json'
    Accept = 'application/json'
}

Invoke-RestMethod `
    -Method Post `
    -Uri 'http://127.0.0.1:8090/encerrar-ciot' `
    -Headers $headers `
    -InFile (Join-Path $PSScriptRoot 'request_encerramento.json')
