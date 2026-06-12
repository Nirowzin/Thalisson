# Como instalar a API CIOT dentro do sistema online

Esta pasta `api` foi preparada para ser colocada dentro do sistema online da empresa.

## 1. Onde colocar

Copie a pasta inteira `api` para dentro da raiz publica do sistema.

Exemplo:

```text
/public_html/api
```

ou:

```text
/var/www/html/api
```

ou no Windows/IIS:

```text
C:\inetpub\wwwroot\sistema\api
```

Depois disso, a API ficara acessivel assim:

```text
https://dominio-do-sistema.com.br/api
https://dominio-do-sistema.com.br/api/emitir-ciot
https://dominio-do-sistema.com.br/api/encerrar-ciot
https://dominio-do-sistema.com.br/api/teste.html
```

## 2. Requisitos do servidor

O servidor precisa ter:

```text
PHP 8+
extensao curl
extensao json
HTTPS ativo
permissao de escrita na pasta api/logs
```

## 3. Arquivo principal

A entrada da API e:

```text
api/index.php
```

Se o servidor usar Apache, o arquivo `api/.htaccess` ja faz o roteamento.

Se o servidor usar IIS, o arquivo `api/web.config` ja faz o roteamento.

## 4. Arquivos que nao devem ser acessados publicamente

As pastas abaixo sao internas e nao devem abrir pelo navegador:

```text
api/src
api/config
api/logs
api/docs
api/examples
```

Os arquivos `.htaccess` e `web.config` ja tentam bloquear isso. Mesmo assim, o ideal em producao e configurar o servidor para proteger essas pastas.

## 5. Configuracao do token

A empresa que administra a API deve criar um Bearer Token para o sistema que vai consumir a API.

Exemplo:

```text
token-cliente-empresa-123
```

No servidor, configure:

```text
API_BEARER_TOKEN=token-cliente-empresa-123
```

O sistema chamador usara esse token no header:

```text
Authorization: Bearer token-cliente-empresa-123
```

## 6. Homologacao

Manter homologacao por enquanto:

```text
CIOT_ENV=homologation
```

Configure a URL de homologacao do provedor CIOT:

```text
CIOT_HOMOLOGATION_URL=https://homologacao.provedor-ciot.com.br/api/v1
```

Configure o token do provedor CIOT:

```text
CIOT_PROVIDER_TOKEN=token-do-provedor-ciot
```

## 7. Certificado digital

O certificado A1 deve ficar no servidor da API, nao no sistema chamador.

Se o provedor exigir certificado PFX:

```text
CIOT_CLIENT_CERT_PATH=/caminho/seguro/certificado.pfx
CIOT_CLIENT_CERT_PASSWORD=senha-do-pfx
CIOT_CLIENT_CERT_TYPE=P12
```

Nao colocar senha de certificado dentro do codigo.

## 8. Como o sistema chama a API

Emissao:

```text
POST https://dominio-do-sistema.com.br/api/emitir-ciot
```

Encerramento:

```text
POST https://dominio-do-sistema.com.br/api/encerrar-ciot
```

Headers:

```text
Authorization: Bearer token-cliente-empresa-123
Content-Type: application/json
Accept: application/json
```

## 9. Exemplo AJAX de emissao

```javascript
const payload = {
  cpf_motorista: '529.982.247-25',
  nome_motorista: 'Joao da Silva',
  placa_veiculo: 'ABC1D23',
  rntrc: '12345678',
  valor_frete: 2500.75,
  origem: {
    cidade: 'Sao Paulo',
    uf: 'SP'
  },
  destino: {
    cidade: 'Curitiba',
    uf: 'PR'
  },
  mdfe: {
    chave: '31260632256965000136580010000000211900000219',
    numero: '21',
    serie: '1'
  },
  cte: {
    chave: '31260632256965000136570010000000871164000000'
  },
  referencia_externa: 'PEDIDO-12345'
};

fetch('/api/emitir-ciot', {
  method: 'POST',
  headers: {
    Authorization: 'Bearer token-cliente-empresa-123',
    'Content-Type': 'application/json',
    Accept: 'application/json'
  },
  body: JSON.stringify(payload)
})
  .then(response => response.json())
  .then(retorno => {
    if (retorno.sucesso) {
      console.log('CIOT gerado:', retorno.ciot);
      console.log('Protocolo:', retorno.protocolo);
      console.log('Data emissao:', retorno.data_emissao);
    } else {
      alert(retorno.mensagem);
    }
  });
```

## 10. Exemplo AJAX de encerramento

```javascript
const encerramento = {
  ciot: '124242264104',
  protocolo: 'HML-260EC4BA2F71',
  data_encerramento: new Date().toISOString(),
  motivo: 'ENTREGA_CONCLUIDA',
  observacao: 'Operacao finalizada pelo sistema.'
};

fetch('/api/encerrar-ciot', {
  method: 'POST',
  headers: {
    Authorization: 'Bearer token-cliente-empresa-123',
    'Content-Type': 'application/json',
    Accept: 'application/json'
  },
  body: JSON.stringify(encerramento)
})
  .then(response => response.json())
  .then(retorno => {
    if (retorno.sucesso) {
      console.log('CIOT encerrado:', retorno.ciot);
      console.log('Data encerramento:', retorno.data_encerramento);
    } else {
      alert(retorno.mensagem);
    }
  });
```

## 11. Retorno da API

Emissao com sucesso:

```json
{
  "sucesso": true,
  "mensagem": "CIOT emitido com sucesso.",
  "ciot": "124242264104",
  "protocolo": "HML-260EC4BA2F71",
  "data_emissao": "2026-06-12T11:13:05-03:00"
}
```

Encerramento com sucesso:

```json
{
  "sucesso": true,
  "mensagem": "CIOT encerrado com sucesso.",
  "ciot": "124242264104",
  "protocolo": "HML-260EC4BA2F71",
  "data_emissao": null,
  "tipo_operacao": "encerramento",
  "data_encerramento": "2026-06-12T11:00:00-03:00"
}
```

Erro:

```json
{
  "sucesso": false,
  "mensagem": "Descricao do erro.",
  "ciot": null,
  "protocolo": null,
  "data_emissao": null
}
```

## 12. Impressao

A impressao deve ser gerada pelo sistema usando o retorno da API.

Campos principais:

```text
sucesso
mensagem
ciot
protocolo
data_emissao
data_encerramento
tipo_operacao
```

## 13. Teste rapido

Abrir no navegador:

```text
https://dominio-do-sistema.com.br/api/teste.html
```

Se estiver local:

```text
http://127.0.0.1:8090/teste.html
```

## 14. Checklist de entrega

Antes de liberar para a empresa, conferir:

```text
API em HTTPS
Bearer Token forte configurado
CORS configurado para o dominio correto
logs protegidos
pasta api/logs com permissao de escrita
src/config/logs bloqueados publicamente
homologacao configurada
certificado configurado se o provedor exigir
emissao testada
encerramento testado
impressao testada
```
