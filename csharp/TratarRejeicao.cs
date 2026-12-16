// Rejeições: MOC 7.0, Anexo I
// https://www.nfe.fazenda.gov.br/portal/listaConteudo.aspx?tipoConteudo=ndIjl+iEFdE%3D
// .NET 6+: dotnet new console, troque o Program.cs por este arquivo e rode `dotnet run -- 539`.

using System.Net.Http.Json;
using System.Text.Json;

var cStat = args.Length > 0 ? args[0] : "539";
Console.WriteLine($"cStat {cStat}: {Rejeicoes.AcaoPara(cStat)}");

var explicacao = await Rejeicoes.ExplicarAsync(cStat, Environment.GetEnvironmentVariable("REJEICAO_API_KEY") ?? "demo");
if (explicacao is JsonElement e)
{
    Console.WriteLine(e.GetProperty("mensagem_oficial").GetString());
    Console.WriteLine($"Fonte: {e.GetProperty("fonte").GetProperty("url").GetString()}");
}

static class Rejeicoes
{
    public static string AcaoPara(string cStat) => cStat switch
    {
        "204" or "539" => "consultar_chave", // duplicidade: não reenviar
        "225" => "corrigir_xml",             // schema: validar contra o XSD antes de reenviar
        _ => "falha_generica",
    };

    // Explicação da rejeição (causas, passos, responsável, fonte). null sem chave ou em erro.
    public static async Task<JsonElement?> ExplicarAsync(string cStat, string? apiKey)
    {
        if (string.IsNullOrEmpty(apiKey)) return null;

        using var http = new HttpClient { Timeout = TimeSpan.FromSeconds(5) };
        http.DefaultRequestHeaders.Add("X-API-Key", apiKey);

        try
        {
            var r = await http.GetAsync($"https://app.rejeicaonfe.com.br/api/v1/rejeicoes/{Uri.EscapeDataString(cStat)}");
            // Chave "demo" (padrão): pública, só 204, 225, 539 e 778, 60 req/h por IP. Sua chave: REJEICAO_API_KEY.
            // 401 = chave inválida; 403 = código fora da demo; 429 = limite (demo por hora, plano por mês). O emissor segue sem a explicação.
            if (!r.IsSuccessStatusCode) return null;

            var corpo = await r.Content.ReadFromJsonAsync<JsonElement>();
            return corpo.GetProperty("data");
        }
        catch (HttpRequestException)
        {
            return null;
        }
        catch (TaskCanceledException)
        {
            return null;
        }
    }
}
