<?php

declare(strict_types=1);

// Rejeições: MOC 7.0, Anexo I
// https://www.nfe.fazenda.gov.br/portal/listaConteudo.aspx?tipoConteudo=ndIjl+iEFdE%3D

enum AcaoRejeicao: string
{
    case ConsultarChave = 'consultar_chave'; // 204 e 539: não reenviar
    case CorrigirXml = 'corrigir_xml';       // 225: validar contra o XSD antes de reenviar
    case FalhaGenerica = 'falha_generica';

    public static function paraCStat(string $cStat): self
    {
        return match ($cStat) {
            '204', '539' => self::ConsultarChave,
            '225' => self::CorrigirXml,
            default => self::FalhaGenerica,
        };
    }
}

/** Explicação da rejeição (causas, passos, responsável, fonte). Null sem chave ou em erro. */
function explicarRejeicao(string $cStat, ?string $apiKey): ?array
{
    if ($apiKey === null || $apiKey === '') {
        return null;
    }

    $ch = curl_init('https://app.rejeicaonfe.com.br/api/v1/rejeicoes/' . rawurlencode($cStat));
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['X-API-Key: ' . $apiKey, 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
    ]);
    $corpo = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Chave 'demo' (padrão): pública, só 204, 225, 539 e 778, 60 req/h por IP. Sua chave: REJEICAO_API_KEY.
    // 401 = chave inválida; 403 = código fora da demo; 429 = limite (demo por hora, plano por mês). O emissor segue sem a explicação.
    if ($status !== 200 || !is_string($corpo)) {
        return null;
    }

    return json_decode($corpo, true)['data'] ?? null;
}

$cStat = $argv[1] ?? '539';
$acao = AcaoRejeicao::paraCStat($cStat);
$explicacao = explicarRejeicao($cStat, getenv('REJEICAO_API_KEY') ?: 'demo');

echo "cStat {$cStat}: {$acao->value}" . PHP_EOL;

if ($explicacao !== null) {
    echo $explicacao['mensagem_oficial'] . PHP_EOL;
    echo 'Fonte: ' . $explicacao['fonte']['url'] . PHP_EOL;
}
