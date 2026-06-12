# Fluxo operacional CIOT no ERP

## Emissao

1. Usuario abre a tela CIOT no ERP.
2. Usuario seleciona o XML MDF-e ou CT-e.
3. ERP extrai os dados do XML.
4. ERP mostra os dados para conferencia.
5. Usuario clica em `Emitir CIOT`.
6. ERP chama a API CIOT em `/emitir-ciot`.
7. ERP grava retorno no banco.
8. ERP libera `Imprimir` e `Encerrar CIOT`.

## Encerramento

1. Usuario abre uma operacao com CIOT emitido.
2. Usuario clica em `Encerrar CIOT`.
3. ERP envia `ciot`, `protocolo`, data e motivo para `/encerrar-ciot`.
4. ERP grava retorno no banco.
5. ERP altera status para `ENCERRADO`.

## Impressao

A impressao deve sair dos dados salvos no ERP, nao depender de nova chamada online.

Campos recomendados:

```text
CIOT
Protocolo
Status
Data de emissao
Data de encerramento
Motorista
CPF
Placa
RNTRC
Origem
Destino
Valor frete
Chave MDF-e
Chave CT-e
```

## Regras fiscais e operacionais

- Nao emitir CIOT duplicado para a mesma operacao.
- Sempre registrar payload enviado e retorno recebido.
- Usar homologacao ate validacao final.
- Usar producao somente com credenciais oficiais.
- Certificado A1 deve ficar protegido no servidor.
- Senha de certificado nunca deve ficar visivel para usuario comum.
