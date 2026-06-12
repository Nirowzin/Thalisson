<?php

declare(strict_types=1);

// Exemplo de referencia para o backend do ERP.
// Adapte para o framework/banco usado no seu sistema.

function salvarEmissaoCiot(PDO $pdo, int $clienteId, array $payload, array $retorno, int $usuarioId): int
{
    $sql = '
        INSERT INTO ciot_operacoes (
            cliente_id,
            mdfe_chave,
            cte_chave,
            referencia_externa,
            cpf_motorista,
            nome_motorista,
            placa_veiculo,
            rntrc,
            valor_frete,
            origem_cidade,
            origem_uf,
            destino_cidade,
            destino_uf,
            ciot,
            protocolo,
            data_emissao,
            status,
            payload_emissao,
            retorno_emissao,
            usuario_emissao_id
        ) VALUES (
            :cliente_id,
            :mdfe_chave,
            :cte_chave,
            :referencia_externa,
            :cpf_motorista,
            :nome_motorista,
            :placa_veiculo,
            :rntrc,
            :valor_frete,
            :origem_cidade,
            :origem_uf,
            :destino_cidade,
            :destino_uf,
            :ciot,
            :protocolo,
            :data_emissao,
            :status,
            :payload_emissao,
            :retorno_emissao,
            :usuario_emissao_id
        )
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'cliente_id' => $clienteId,
        'mdfe_chave' => $payload['mdfe']['chave'] ?? null,
        'cte_chave' => $payload['cte']['chave'] ?? null,
        'referencia_externa' => $payload['referencia_externa'] ?? null,
        'cpf_motorista' => preg_replace('/\D+/', '', (string)$payload['cpf_motorista']),
        'nome_motorista' => $payload['nome_motorista'],
        'placa_veiculo' => preg_replace('/[^A-Z0-9]/i', '', (string)$payload['placa_veiculo']),
        'rntrc' => preg_replace('/\D+/', '', (string)$payload['rntrc']),
        'valor_frete' => $payload['valor_frete'],
        'origem_cidade' => $payload['origem']['cidade'],
        'origem_uf' => $payload['origem']['uf'],
        'destino_cidade' => $payload['destino']['cidade'],
        'destino_uf' => $payload['destino']['uf'],
        'ciot' => $retorno['ciot'] ?? null,
        'protocolo' => $retorno['protocolo'] ?? null,
        'data_emissao' => isset($retorno['data_emissao']) ? date('Y-m-d H:i:s', strtotime((string)$retorno['data_emissao'])) : null,
        'status' => !empty($retorno['sucesso']) ? 'EMITIDO' : 'ERRO',
        'payload_emissao' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'retorno_emissao' => json_encode($retorno, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'usuario_emissao_id' => $usuarioId,
    ]);

    return (int)$pdo->lastInsertId();
}

function salvarEncerramentoCiot(PDO $pdo, int $operacaoId, array $payload, array $retorno, int $usuarioId): void
{
    $sql = '
        UPDATE ciot_operacoes
        SET
            data_encerramento = :data_encerramento,
            status = :status,
            payload_encerramento = :payload_encerramento,
            retorno_encerramento = :retorno_encerramento,
            usuario_encerramento_id = :usuario_encerramento_id
        WHERE id = :id
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'id' => $operacaoId,
        'data_encerramento' => isset($retorno['data_encerramento']) ? date('Y-m-d H:i:s', strtotime((string)$retorno['data_encerramento'])) : date('Y-m-d H:i:s'),
        'status' => !empty($retorno['sucesso']) ? 'ENCERRADO' : 'ERRO',
        'payload_encerramento' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'retorno_encerramento' => json_encode($retorno, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'usuario_encerramento_id' => $usuarioId,
    ]);
}
