# Integracao CIOT no ERP

Este pacote explica como colocar a emissao de CIOT dentro do ERP usando a API CIOT online.

Objetivo:

```text
Usuario do ERP seleciona/importa XML MDF-e ou CT-e
ERP extrai os dados fiscais
ERP monta JSON padronizado
ERP envia para API CIOT
API retorna CIOT/protocolo
ERP mostra somente os botoes: Emitir CIOT, Encerrar CIOT, Imprimir
```

## 1. Estrutura desta pasta

```text
erp-integracao/
  README_ERP_CIOT.md
  sql/mysql_ciot.sql
  frontend/ciot-erp.html
  frontend/ciot-erp.js
  backend/exemplo_php_salvar_retorno.php
  docs/fluxo_operacional.md
```

## 2. Como o ERP deve funcionar

O ERP deve ter uma tela de CIOT dentro do cadastro/rotina de transporte.

Na tela:

```text
1. Botao Selecionar XML MDF-e/CT-e
2. Botao Emitir CIOT
3. Botao Encerrar CIOT
4. Botao Imprimir
```

O usuario nao precisa instalar nada. Tudo roda no ERP online e na API CIOT online.

## 3. URL da API CIOT

No ERP, configure a URL da API CIOT:

```text
https://sua-api.onrender.com
```

Rotas usadas:

```text
POST /emitir-ciot
POST /encerrar-ciot
```

Exemplo final:

```text
https://sua-api.onrender.com/emitir-ciot
https://sua-api.onrender.com/encerrar-ciot
```

## 4. Token

No ERP, salve o token da API CIOT em configuracao segura.

Header enviado pelo ERP:

```text
Authorization: Bearer TOKEN_CONFIGURADO_NO_RENDER
Content-Type: application/json
Accept: application/json
```

O token precisa ser igual ao `API_BEARER_TOKEN` configurado no Render.

## 5. Fluxo de emissao

```text
Usuario seleciona XML
ERP le XML
ERP extrai dados
ERP valida campos obrigatorios
ERP verifica se ja existe CIOT para o MDF-e/CT-e
ERP chama POST /emitir-ciot
ERP grava retorno no banco
ERP libera botao Imprimir e Encerrar
```

## 6. Campos extraidos do MDF-e

O MDF-e costuma conter os campos mais completos para CIOT.

Campos extraidos:

```text
CPF motorista: condutor/CPF
Nome motorista: condutor/xNome
Placa: veicTracao/placa
RNTRC: infANTT/RNTRC
Valor frete: infPag/vContrato
Origem cidade: infMunCarrega/xMunCarrega
Origem UF: ide/UFIni
Destino cidade: infMunDescarga/xMunDescarga
Destino UF: ide/UFFim
Chave MDF-e: infMDFe/@Id
Chave CT-e: infCTe/chCTe
```

## 7. Sobre CT-e

O CT-e pode nao ter todos os dados exigidos para CIOT, principalmente RNTRC, condutor e placa.

Regra recomendada:

```text
Preferir MDF-e para emitir CIOT.
Se usar CT-e, o ERP deve completar os campos faltantes com dados do cadastro do transporte.
```

## 8. JSON enviado para emissao

```json
{
  "cpf_motorista": "48465879672",
  "nome_motorista": "Edmilson Ferreira",
  "placa_veiculo": "OPN7295",
  "rntrc": "00129944",
  "valor_frete": 26410.65,
  "origem": {
    "cidade": "Sete Lagoas",
    "uf": "MG"
  },
  "destino": {
    "cidade": "Uberlandia",
    "uf": "MG"
  },
  "mdfe": {
    "chave": "31260632256965000136580010000000211900000219",
    "numero": "21",
    "serie": "1",
    "data_emissao": "2026-06-11T14:48:00-03:00",
    "emitente_cnpj": "32256965000136",
    "emitente_nome": "GRG TRANSPORTES LTDA"
  },
  "cte": {
    "chave": "31260632256965000136570010000000871164000000"
  },
  "referencia_externa": "MDFE-31260632256965000136580010000000211900000219"
}
```

## 9. Retorno da emissao

```json
{
  "sucesso": true,
  "mensagem": "CIOT emitido com sucesso.",
  "ciot": "209369576465",
  "protocolo": "HML-084D298E753E",
  "data_emissao": "2026-06-12T10:39:32-03:00"
}
```

O ERP deve salvar:

```text
ciot
protocolo
data_emissao
payload enviado
retorno recebido
usuario emissor
data/hora da emissao
status = EMITIDO
```

## 10. Fluxo de encerramento

Quando a viagem terminar:

```text
ERP busca CIOT salvo
ERP monta JSON de encerramento
ERP chama POST /encerrar-ciot
ERP salva retorno
ERP muda status para ENCERRADO
```

JSON minimo:

```json
{
  "ciot": "209369576465"
}
```

JSON recomendado:

```json
{
  "ciot": "209369576465",
  "protocolo": "HML-084D298E753E",
  "data_encerramento": "2026-06-12T18:00:00-03:00",
  "motivo": "ENTREGA_CONCLUIDA",
  "observacao": "Operacao encerrada pelo ERP.",
  "cidade_encerramento": {
    "cidade": "Uberlandia",
    "uf": "MG"
  },
  "referencia_externa": "MDFE-31260632256965000136580010000000211900000219"
}
```

## 11. Impressao

O ERP deve imprimir usando os dados salvos no banco e o retorno da API.

Campos minimos da impressao:

```text
Empresa/CNPJ
Motorista/CPF
Placa
RNTRC
Origem
Destino
Valor do frete
Chave MDF-e
Chave CT-e, se houver
Numero CIOT
Protocolo
Data emissao
Data encerramento, se houver
Status
```

## 12. Controle contra duplicidade

Antes de emitir, o ERP deve verificar:

```sql
SELECT * FROM ciot_operacoes WHERE mdfe_chave = ? AND status IN ('EMITIDO', 'ENCERRADO');
```

Se ja existir, nao emitir novamente.

## 13. Onde cada coisa entra no ERP

```text
Banco de dados: use sql/mysql_ciot.sql
Tela/botoes: use frontend/ciot-erp.html como base
JavaScript: use frontend/ciot-erp.js
Salvar retorno no backend: use backend/exemplo_php_salvar_retorno.php como referencia
Manual operacional: docs/fluxo_operacional.md
```

## 14. Sequencia para implantar

```text
1. Rodar SQL no banco do ERP
2. Criar tela CIOT no ERP
3. Configurar URL da API CIOT
4. Configurar Bearer Token
5. Implementar upload/leitura do XML
6. Montar payload JSON
7. Chamar /emitir-ciot
8. Salvar retorno
9. Criar impressao
10. Implementar /encerrar-ciot
11. Testar MDF-e real em homologacao
```
