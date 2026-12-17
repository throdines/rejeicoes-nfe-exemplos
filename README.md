# Tratando rejeições 204, 539 e 225 da NF-e no seu emissor

## 1. Crie sua chave grátis (100 consultas/mês, sem cartão)

https://app.rejeicaonfe.com.br/assinar/api?origem=github

Só o e-mail. A chave aparece na tela e consulta qualquer rejeição da NF-e e qualquer cClassTrib,
até 100 consultas por mês. Use-a no cabeçalho `X-API-Key`:

```bash
curl -H "X-API-Key: sua_chave" https://app.rejeicaonfe.com.br/api/v1/rejeicoes/204
```

A resposta traz a mensagem oficial, as causas, os passos de solução, o responsável e a fonte.
Nos exemplos abaixo, defina `REJEICAO_API_KEY` com a sua chave.

Precisa de mais consultas ou de validar XML: Básico R$ 29/mês ou Pro R$ 79/mês, na mesma página.

## Alternativa: chave pública `demo`, sem cadastro

```bash
curl -H "X-API-Key: demo" https://app.rejeicaonfe.com.br/api/v1/rejeicoes/204
```

A chave `demo` responde só a 5 códigos de exemplo, até 60 requisições por hora por IP:

| Código | Chamada |
|---|---|
| Rejeição 204 | `GET /api/v1/rejeicoes/204` |
| Rejeição 225 | `GET /api/v1/rejeicoes/225` |
| Rejeição 539 | `GET /api/v1/rejeicoes/539` |
| Rejeição 778 | `GET /api/v1/rejeicoes/778` |
| cClassTrib 000001 | `GET /api/v1/cclasstrib/000001` |

Outro código com a `demo` devolve 403. Para qualquer código, use a chave grátis do passo 1.

Exemplos curtos (PHP, Node.js e C#) de como um emissor de NF-e/NFC-e pode reagir a três rejeições
comuns da SEFAZ sem piorar o problema: reenviar às cegas, avançar a numeração ou abrir chamado
sem saber de quem é a correção.

Código e mensagem de cada rejeição vêm do **MOC 7.0, Anexo I (Leiaute e Regras de Validação)**,
publicado no Portal da NF-e:
https://www.nfe.fazenda.gov.br/portal/listaConteudo.aspx?tipoConteudo=ndIjl+iEFdE%3D

> Conteúdo informativo, não é orientação fiscal para o seu caso. Confira sempre a fonte oficial
> linkada e a versão do leiaute que o seu emissor usa.

## As três rejeições

| cStat | Mensagem oficial (MOC 7.0, Anexo I) | O que significa | Reenviar? |
|---|---|---|---|
| 204 | Duplicidade de NF-e | Já existe nota autorizada com **a mesma chave** de acesso. | Não. Consulte a chave e grave a autorização que já existe. |
| 539 | Duplicidade de NF-e com diferença na Chave de Acesso | Mesmo CNPJ, modelo, série e número já autorizados, mas **com outra chave**. | Não. Recupere a chave autorizada; corrija o que remontou a chave. |
| 225 | Falha no Schema XML do lote de NFe | O XML não passou no XSD do leiaute (tag faltando, fora de ordem, tamanho, caractere). | Só depois de corrigir e validar o XML localmente contra o XSD. |

Fonte das três linhas: [MOC 7.0, Anexo I](https://www.nfe.fazenda.gov.br/portal/listaConteudo.aspx?tipoConteudo=ndIjl+iEFdE%3D).

### 204: mesma chave já autorizada
Causas que aparecem na prática: reenvio depois de queda de rede (a SEFAZ autorizou, o emissor não
gravou o retorno), contingência retransmitida em modo normal, contador de numeração reiniciado.
Tratamento: não reenvie e não avance o número; consulte a chave na SEFAZ e, se estiver autorizada,
grave o XML de autorização e marque o documento como emitido. Na origem: grave o retorno da SEFAZ
antes de qualquer nova tentativa.

### 539: mesmo número, chave diferente
Quase sempre o emissor remontou um componente da chave entre uma tentativa e outra: um `cNF`
aleatório novo, `tpEmis` trocado ao sair da contingência, ou o AAMM da chave que virou o mês.
Tratamento: consulte número e série, recupere a chave autorizada e adote essa nota. Na origem:
persista o `cNF` junto com o número, para que a retentativa gere exatamente a mesma chave.

### 225: falha de schema
Leia a mensagem completa do retorno (às vezes nomeia o elemento), valide o XML contra o XSD oficial
do leiaute no seu ambiente, confira o encoding (UTF-8 sem BOM, sem caractere de controle) e se a
versão declarada no XML é a mesma da estrutura montada.

## O padrão nos exemplos

Os três exemplos fazem a mesma coisa:

1. recebem o `cStat` do retorno da SEFAZ;
2. decidem a ação no emissor (`consultar_chave`, `corrigir_xml` ou `falha_generica`), sem reenviar
   nas duplicidades;
3. opcionalmente buscam a explicação completa (causas, passos, responsável e link da fonte) para
   mostrar ao usuário na hora do erro.

| Pasta | Linguagem |
|---|---|
| [`php/`](php/tratar_rejeicao.php) | PHP 8.1+ (cURL) |
| [`node/`](node/tratarRejeicao.mjs) | Node.js 18+ (`fetch` nativo) |
| [`csharp/`](csharp/TratarRejeicao.cs) | C# / .NET 6+ (`HttpClient`) |

O passo 3 usa a API de rejeições do rejeicaonfe.com.br (chave no cabeçalho `X-API-Key`). Os exemplos
usam a chave pública `demo` por padrão, que já responde a 204, 225 e 539:

```bash
php php/tratar_rejeicao.php 204
node node/tratarRejeicao.mjs 539
```

Com a sua chave (a grátis serve), defina a variável antes de rodar:

```bash
export REJEICAO_API_KEY=sua_chave
```

Se a API não responder (403 fora dos códigos da `demo`, 401 chave inválida, 429 limite), o exemplo
devolve só a ação do passo 2. A mesma explicação pode ser lida de graça, sem API, em
`https://rejeicaonfe.com.br/rejeicao/<cStat>/`.

Sobre a API (endpoints, planos e limites): https://rejeicaonfe.com.br/api/?origem=github
Chave grátis ou plano pago: https://app.rejeicaonfe.com.br/assinar/api?origem=github

## Licença
MIT. Use, copie e adapte à vontade.
