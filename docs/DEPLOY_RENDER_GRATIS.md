# Como deixar a API CIOT online gratis no Render

Recomendacao: usar o Render para homologacao e testes online.

Site:

```text
https://render.com
```

O Render gera uma URL HTTPS publica, por exemplo:

```text
https://ciot-api.onrender.com
```

A API ficara disponivel em:

```text
https://ciot-api.onrender.com/emitir-ciot
https://ciot-api.onrender.com/encerrar-ciot
https://ciot-api.onrender.com/teste.html
```

## 1. Por que usar Render?

Vantagens para homologacao:

```text
plano gratis
HTTPS automatico
suporte a Docker
variaveis de ambiente/secrets
bom para API REST
```

Limitacoes:

```text
no plano gratis pode dormir quando fica sem uso
nao e ideal para producao fiscal definitiva
certificado A1/PFX precisa ser tratado com cuidado
```

## 2. Arquivos ja preparados

Foram criados no projeto:

```text
Dockerfile
.dockerignore
render.yaml
```

Esses arquivos permitem subir a API no Render usando Docker.

## 3. Passo a passo

### 3.1 Criar repositorio no GitHub

Crie um repositorio no GitHub e envie o projeto `D:\windows\CIOT`.

Nao envie arquivos sensiveis:

```text
.env
*.pfx
*.p12
logs/*.log
```

O arquivo `.dockerignore` ja ajuda a evitar isso no deploy Docker.

### 3.2 Criar Web Service no Render

No Render:

```text
New +
Web Service
Connect GitHub repository
```

Escolha o repositorio da API CIOT.

Configure:

```text
Environment: Docker
Plan: Free
```

O Render deve detectar o `Dockerfile` automaticamente.

### 3.3 Configurar variaveis de ambiente

No painel do Render, configure:

```text
CIOT_ENV=homologation
API_BEARER_TOKEN=token-forte-para-o-sistema-cliente
CIOT_PROVIDER_TOKEN=token-do-provedor-ciot
CIOT_HOMOLOGATION_URL=https://homologacao.provedor-ciot.com.br/api/v1
CIOT_CORS_ALLOWED_ORIGIN=https://dominio-do-sistema-cliente.com.br
```

Para teste aberto, pode usar:

```text
CIOT_CORS_ALLOWED_ORIGIN=*
```

Para sistema real, use o dominio correto.

### 3.4 Deploy

Clique em:

```text
Create Web Service
```

Aguarde o build finalizar.

O Render vai gerar uma URL parecida com:

```text
https://ciot-api.onrender.com
```

## 4. Como o sistema online chama

Emissao:

```javascript
fetch('https://ciot-api.onrender.com/emitir-ciot', {
  method: 'POST',
  headers: {
    Authorization: 'Bearer token-forte-para-o-sistema-cliente',
    'Content-Type': 'application/json',
    Accept: 'application/json'
  },
  body: JSON.stringify(payloadCompleto)
})
  .then(response => response.json())
  .then(retorno => console.log(retorno));
```

Encerramento:

```javascript
fetch('https://ciot-api.onrender.com/encerrar-ciot', {
  method: 'POST',
  headers: {
    Authorization: 'Bearer token-forte-para-o-sistema-cliente',
    'Content-Type': 'application/json',
    Accept: 'application/json'
  },
  body: JSON.stringify({
    ciot: '124242264104',
    protocolo: 'HML-260EC4BA2F71',
    motivo: 'ENTREGA_CONCLUIDA'
  })
})
  .then(response => response.json())
  .then(retorno => console.log(retorno));
```

## 5. Como testar depois de online

Abra:

```text
https://ciot-api.onrender.com/
```

Deve retornar status JSON.

Abra:

```text
https://ciot-api.onrender.com/teste.html
```

Use a pagina para testar emissao, encerramento e impressao.

## 6. Certificado digital no Render

Para homologacao simples, normalmente teste primeiro sem certificado, dependendo do provedor.

Se o provedor exigir certificado A1/PFX, o ideal e usar um servidor/VPS pago ou configurar secrets com muito cuidado.

Nao suba o `.pfx` no GitHub.

Opcoes seguras:

```text
usar VPS com arquivo PFX protegido
usar secret/base64 no Render e recriar o arquivo no container durante boot
usar storage seguro externo
```

Para producao fiscal real, recomendacao: VPS propria ou servidor controlado pela empresa.

## 7. Alternativas gratis

Outras opcoes:

```text
Railway
Fly.io
Koyeb
```

Mas a recomendacao para comecar e:

```text
Render
```

Hospedagens PHP gratis comuns nao sao recomendadas para CIOT porque podem bloquear cURL, Authorization header, logs, timeout ou certificado.
