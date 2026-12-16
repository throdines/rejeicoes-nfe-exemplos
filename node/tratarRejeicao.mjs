// Rejeições: MOC 7.0, Anexo I
// https://www.nfe.fazenda.gov.br/portal/listaConteudo.aspx?tipoConteudo=ndIjl+iEFdE%3D

const ACOES = {
  204: 'consultar_chave', // mesma chave já autorizada: não reenviar
  539: 'consultar_chave', // mesmo número, outra chave: não reenviar
  225: 'corrigir_xml', // schema: validar contra o XSD antes de reenviar
};

export function acaoParaCStat(cStat) {
  return ACOES[cStat] ?? 'falha_generica';
}

// Explicação da rejeição (causas, passos, responsável, fonte). null sem chave ou em erro.
export async function explicarRejeicao(cStat, apiKey = process.env.REJEICAO_API_KEY || 'demo') {
  if (!apiKey) return null;

  const r = await fetch(
    `https://app.rejeicaonfe.com.br/api/v1/rejeicoes/${encodeURIComponent(cStat)}`,
    { headers: { 'X-API-Key': apiKey }, signal: AbortSignal.timeout(5000) },
  );
  // Chave 'demo' (padrão): pública, só 204, 225, 539 e 778, 60 req/h por IP. Sua chave: REJEICAO_API_KEY.
  // 401 = chave inválida; 403 = código fora da demo; 429 = limite (demo por hora, plano por mês). O emissor segue sem a explicação.
  if (!r.ok) return null;

  const { data } = await r.json();
  return data;
}

const cStat = process.argv[2] ?? '539';
console.log(`cStat ${cStat}: ${acaoParaCStat(cStat)}`);

const explicacao = await explicarRejeicao(cStat).catch(() => null);
if (explicacao) {
  console.log(explicacao.mensagem_oficial);
  console.log(`Fonte: ${explicacao.fonte.url}`);
}
