# Manual de Integracao - API CIOT

Este manual explica como integrar um sistema externo com a API CIOT, como usar Bearer Token, como trabalhar com varios clientes e como proteger o certificado digital.

## 1. Visao geral

A API CIOT deve funcionar como um servico separado entre o sistema do cliente e o provedor CIOT.

Fluxo:

```text
Sistema do cliente -> API CIOT -> Provedor CIOT
```

O sistema do cliente envia um JSON completo para a API CIOT. A API valida os dados, registra logs, comunica com o provedor CIOT e retorna um JSON padronizado.

Rotas principais:

```text
POST /emitir-ciot
POST /encerrar-ciot
GET  /teste.html
GET  /
```

## 2. Quem fornece o Bearer Token?

Existem dois Bearer Tokens diferentes.

### 2.1 Token do sistema cliente para a API CIOT

Este token deve ser criado por quem administra a API CIOT.

Exemplo:

```text
Authorization: Bearer token-do-cliente-abc
```

O sistema do cliente usa esse token para chamar a API CIOT.

Nunca envie esse token no corpo do JSON. Ele deve ir somente no header HTTP `Authorization`.

### 2.2 Token da API CIOT para o provedor CIOT

Este token e fornecido pelo provedor CIOT, integradora ou plataforma homologada.

A API CIOT usa esse token internamente para se comunicar com o provedor.

O sistema do cliente nao precisa conhecer esse token.

Resumo:

```text
Sistema cliente -> usa API_BEARER_TOKEN -> API CIOT
API CIOT -> usa CIOT_PROVIDER_TOKEN -> Provedor CIOT
```

## 3. Varios clientes diferentes

Se a API for usada por varios clientes, cada cliente deve ter um token proprio.

Exemplo:

```text
Cliente A: Bearer token-cliente-a
Cliente B: Bearer token-cliente-b
Cliente C: Bearer token-cliente-c
```

Isso permite:

- bloquear um cliente sem afetar os outros;
- separar logs;
- identificar origem das requisicoes;
- aplicar regras diferentes no futuro;
- auditar emissoes por cliente.

Recomendacao para producao:

```text
clientes.json, banco de dados ou painel administrativo
```

Exemplo de cadastro de clientes:

```json
{
  "cliente_a": {
    "nome": "Transportadora A",
    "token_hash": "hash-do-token",
    "ativo": true,
    "cnpj": "00000000000100"
  },
  "cliente_b": {
    "nome": "Transportadora B",
    "token_hash": "hash-do-token",
    "ativo": true,
    "cnpj": "11111111000100"
  }
}
```

Por seguranca, em producao o token deve ser salvo com hash, nao em texto puro.

## 4. Certificado digital A1

O certificado A1 nao deve ser enviado pelo sistema do cliente a cada requisicao.

O certificado deve ficar instalado/configurado no servidor onde a API CIOT esta publicada.

Fluxo correto:

```text
Sistema cliente envia JSON -> API CIOT usa certificado no servidor -> Provedor CIOT
```

O sistema do cliente nunca deve receber:

- arquivo `.pfx`;
- senha do certificado;
- chave privada;
- thumbprint sensivel como autenticador.

No projeto atual foi identificado o certificado:

```text
GRG TRANSPORTES LTDA:32256965000136
Thumbprint: 5FFC96F49371C5E734D16121CDC2CA8C7740E15D
```

Em homologacao local, o certificado nao e obrigatorio.

Quando o provedor CIOT exigir certificado, configure no servidor:

```powershell
$env:CIOT_CLIENT_CERT_PATH = 'D:\certificados\grg.pfx'
$env:CIOT_CLIENT_CERT_PASSWORD = 'senha-do-pfx'
$env:CIOT_CLIENT_CERT_TYPE = 'P12'
```

Nao grave a senha do certificado no codigo.

## 5. Ambientes

Por enquanto, usar homologacao.

```powershell
$env:CIOT_ENV = 'homologation'
```

URL de homologacao do provedor:

```powershell
$env:CIOT_HOMOLOGATION_URL = 'https://homologacao.provedor-ciot.com.br/api/v1'
```

Token do provedor:

```powershell
$env:CIOT_PROVIDER_TOKEN = 'token-fornecido-pelo-provedor'
```

Token que o cliente usara para chamar esta API:

```powershell
$env:API_BEARER_TOKEN = 'token-forte-entregue-ao-cliente'
```

CORS para sistema online do cliente:

```powershell
$env:CIOT_CORS_ALLOWED_ORIGIN = 'https://sistema-do-cliente.com.br'
```

## 6. Como o cliente deve chamar a API

Endpoint de emissao:

```text
POST https://ciot.seudominio.com.br/emitir-ciot
```

Headers obrigatorios:

```text
Authorization: Bearer token-forte-entregue-ao-cliente
Content-Type: application/json
Accept: application/json
```

Exemplo AJAX:

```javascript
async function emitirCiot(payload) {
  const response = await fetch('https://ciot.seudominio.com.br/emitir-ciot', {
    method: 'POST',
    headers: {
      Authorization: 'Bearer token-forte-entregue-ao-cliente',
      'Content-Type': 'application/json',
      Accept: 'application/json'
    },
    body: JSON.stringify(payload)
  });

  return await response.json();
}
```

## 7. JSON de emissao

Payload completo recomendado:

```json
{
  "cpf_motorista": "529.982.247-25",
  "nome_motorista": "Joao da Silva",
  "placa_veiculo": "ABC1D23",
  "rntrc": "12345678",
  "valor_frete": 2500.75,
  "origem": {
    "cidade": "Sao Paulo",
    "uf": "SP"
  },
  "destino": {
    "cidade": "Curitiba",
    "uf": "PR"
  },
  "mdfe": {
    "chave": "31260632256965000136580010000000211900000219",
    "numero": "21",
    "serie": "1"
  },
  "cte": {
    "chave": "31260632256965000136570010000000871164000000"
  },
  "referencia_externa": "PEDIDO-12345"
}
```

Campos obrigatorios:

```text
cpf_motorista
nome_motorista
placa_veiculo
rntrc
valor_frete
origem.cidade
origem.uf
destino.cidade
destino.uf
```

## 8. Retorno de emissao

Sucesso:

```json
{
  "sucesso": true,
  "mensagem": "CIOT emitido com sucesso.",
  "ciot": "124242264104",
  "protocolo": "HML-260EC4BA2F71",
  "data_emissao": "2026-06-12T11:13:05-03:00",
  "http_status": 201
}
```

Erro:

```json
{
  "sucesso": false,
  "mensagem": "CPF do motorista invalido.",
  "ciot": null,
  "protocolo": null,
  "data_emissao": null
}
```

O sistema cliente deve gravar no banco:

```text
ciot
protocolo
data_emissao
mensagem
status da operacao
payload enviado
retorno recebido
```

## 9. Encerramento

Endpoint:

```text
POST https://ciot.seudominio.com.br/encerrar-ciot
```

JSON completo:

```json
{
  "ciot": "124242264104",
  "protocolo": "HML-260EC4BA2F71",
  "data_encerramento": "2026-06-12T11:00:00-03:00",
  "motivo": "ENTREGA_CONCLUIDA",
  "observacao": "Entrega concluida pelo sistema.",
  "cidade_encerramento": {
    "cidade": "Curitiba",
    "uf": "PR"
  },
  "mdfe": {
    "chave": "31260632256965000136580010000000211900000219",
    "numero": "21"
  },
  "cte": {
    "chave": "31260632256965000136570010000000871164000000"
  },
  "referencia_externa": "PEDIDO-12345"
}
```

JSON minimo:

```json
{
  "ciot": "124242264104"
}
```

Se `data_encerramento` nao for enviada, a API usa a data/hora atual.

Se `motivo` nao for enviado, a API usa:

```text
ENTREGA_CONCLUIDA
```

Retorno:

```json
{
  "sucesso": true,
  "mensagem": "CIOT encerrado com sucesso.",
  "ciot": "124242264104",
  "protocolo": "HML-260EC4BA2F71",
  "data_emissao": null,
  "http_status": 200,
  "tipo_operacao": "encerramento",
  "data_encerramento": "2026-06-12T11:00:00-03:00"
}
```

## 10. Impressao

A impressao deve ser gerada pelo sistema cliente usando o retorno da API.

Campos recomendados para imprimir:

```text
sucesso
mensagem
ciot
protocolo
data_emissao
data_encerramento
tipo_operacao
referencia_externa
```

Exemplo simples:

```javascript
function imprimirCiot(retorno) {
  const html = `
    <h1>CIOT</h1>
    <p><strong>Status:</strong> ${retorno.sucesso ? 'SUCESSO' : 'FALHA'}</p>
    <p><strong>Mensagem:</strong> ${retorno.mensagem || ''}</p>
    <p><strong>CIOT:</strong> ${retorno.ciot || ''}</p>
    <p><strong>Protocolo:</strong> ${retorno.protocolo || ''}</p>
    <p><strong>Emissao:</strong> ${retorno.data_emissao || ''}</p>
    <p><strong>Encerramento:</strong> ${retorno.data_encerramento || ''}</p>
  `;

  const janela = window.open('', '_blank');
  janela.document.write(html);
  janela.document.close();
  janela.print();
}
```

## 11. Codigos HTTP tratados

A API trata:

```text
200 sucesso
201 criado
400 requisicao invalida
401 nao autorizado
403 acesso negado
404 nao encontrado
429 limite de requisicoes
500 erro interno
502 falha de comunicacao ou resposta inesperada
```

Mesmo quando houver erro, o retorno segue o padrao:

```json
{
  "sucesso": false,
  "mensagem": "Descricao do erro",
  "ciot": null,
  "protocolo": null,
  "data_emissao": null
}
```

## 12. Checklist para entregar ao cliente

Enviar ao cliente:

```text
URL da API
Bearer Token exclusivo do cliente
Manual de payload de emissao
Manual de payload de encerramento
Exemplo AJAX
Exemplo de retorno
Regras de impressao
Ambiente atual: homologacao
Contato para suporte tecnico
```

Nao enviar ao cliente:

```text
Token do provedor CIOT
Senha do certificado
Arquivo PFX
Codigo-fonte sensivel
Logs internos de outros clientes
```

## 13. Checklist tecnico para publicar online

No servidor da API:

```text
PHP 8+
extensao curl
extensao json
HTTPS ativo
variaveis de ambiente configuradas
logs protegidos
pasta publica apontando para public/
CORS limitado ao dominio do cliente
Bearer Token forte por cliente
certificado A1 protegido quando necessario
```

## 14. Testes antes de liberar

Testar:

```text
GET /
GET /teste.html
POST /emitir-ciot com JSON valido
POST /emitir-ciot com CPF invalido
POST /emitir-ciot sem Bearer Token
POST /encerrar-ciot com CIOT valido
POST /encerrar-ciot sem CIOT
impressao a partir do retorno
logs gerados
```

## 15. Observacao sobre homologacao

Enquanto estiver em homologacao, o ambiente deve permanecer:

```text
CIOT_ENV=homologation
```

Somente alterar para producao depois de:

```text
homologacao aprovada
URL de producao confirmada
token de producao recebido
certificado validado
cliente autorizado
```
