# Margem de erro da extração de tecnologias

Medição feita sobre o dataset `develop_glassdoor_dataset.xlsx` (Glassdoor, vagas de desenvolvedor no Brasil) com o `CatalogTechnologyExtractor` e o `reference.json` do projeto.

## Resultado atual

Fonte: somente a coluna `Job_description`. Cada tecnologia conta uma vez por vaga, com a maior confiança encontrada nela.

| Confiança | Tecnologias identificadas | Falsos positivos | Precisão |
|-----------|---------------------------|------------------|----------|
| `High`    | 2.070                     | nenhum conhecido | ≈ 100%   |
| `Medium`  | 108                       | 1 ("Go Daddy")   | ≈ 99%    |
| `Low`     | 31                        | 22               | ≈ 29%    |

- 560 das 663 vagas com descrição (84%) tiveram ao menos uma tecnologia identificada.
- As 663 descrições são processadas em cerca de 40 ms no total.
- Os casos `Medium` e `Low` e todos os nomes de uma letra (`C`, `R`) foram revisados um a um; os `High` foram revisados por amostragem.

### Como usar os níveis

| Mínimo               | Indicado para                                                                                  |
|----------------------|------------------------------------------------------------------------------------------------|
| `Confidence::Medium` | Uso geral: praticamente sem falsos positivos.                                                  |
| `Confidence::Low`    | Quando perder uma tecnologia é pior que um alarme falso (ex.: busca ampla com revisão humana). |

### O que sobra em `Low`

| Termo                                                    | Erros | Acertos | Observação                                         |
|----------------------------------------------------------|-------|---------|----------------------------------------------------|
| `RS` (Rust)                                              | 18    | 0       | Sempre a sigla do Rio Grande do Sul                |
| `BS`, `EX`                                               | 2     | 0       | "BS Investimentos", "CX/EX"                        |
| `less`, `next`                                           | 2     | 0       | "no less than", "next round"                       |
| `node`, `NODE`, `shell`, `ELECTRON`, `iOnic`, `TS`, `EF` | 0     | 9       | Tecnologias reais com grafia diferente do catálogo |

## O dataset

| Item                  | Valor                                                   |
|-----------------------|---------------------------------------------------------|
| Linhas                | 999                                                     |
| Linhas sem descrição  | 336 (334 totalmente vazias)                             |
| Descrições analisadas | 663                                                     |
| Idioma                | Português (só 4 descrições predominantemente em inglês) |
| Formato               | Texto puro com quebras de linha, sem HTML               |
| Tamanho da descrição  | mediana de 878 caracteres, máximo de 9.010              |

## Histórico da medição

### Protótipo inicial (antes dos ajustes)

Título + descrição, contando cada ocorrência:

| Confiança | Ocorrências | Falsos positivos | Precisão |
|-----------|-------------|------------------|----------|
| `High`    | 3.296       | 7                | ≈ 99,8%  |
| `Medium`  | 185         | 26               | ≈ 86%    |
| `Low`     | 69          | 42               | ≈ 39%    |

Principais fontes de erro encontradas: princípios `SOLID` (43 casos), sigla de estado `RS` (18), `R` em "V.R.", "R.E.D." e "R." de Rua (6), "Lua de Mel" (2), `RN`/`BS`/`EX` (3) e "C/" como abreviação de "com" (1).

### Título + descrição × só descrição

| Fonte              | Vagas com tecnologia | Falsos positivos |
|--------------------|----------------------|------------------|
| Título + descrição | 573                  | 75               |
| Só descrição       | 555                  | 74               |
| Só título          | 246                  | 1                |

Ignorar o título remove um único falso positivo e faz 18 vagas ficarem sem tecnologia. Mesmo assim, por decisão de produto, apenas a descrição é analisada.

## Decisões tomadas a partir da análise

- **Fonte do texto:** apenas a coluna `Job_description`.
- **Aliases ambíguos de até 2 caracteres** (`RS`, `RN`, `CS`, `TS`, `EX`, `BS`...) têm confiança `Low`. Nomes canônicos curtos e ambíguos (`Go`) continuam `Medium`.
- **`Solid`** só é reconhecido como `SolidJS`/`Solid.js` (exclusão de `SOLID`).
- **`Lua`** ignora "Lua de Mel".
- **Nomes de uma letra** (`C`, `R`) não casam colados a ponto (`V.R.`, `R.E.D.`, `R.` de Rua) nem seguidos de `/ ` (`C/` = "com").
- **Troca de caixa aceita separador:** `Java Script` → JavaScript, `Type Script` → TypeScript.
- **Separador de até 2 caracteres:** `VB .NET` → Visual Basic.
- **Novas tecnologias:** Delphi, Pascal, COBOL, ABAP, Clojure, Redux, Hibernate, Struts, Quarkus, Entity Framework, Blazor, CodeIgniter, CakePHP, WordPress, Magento.

## Limitações conhecidas

- "linguagem R." no fim de frase não é reconhecido (efeito da regra do ponto).
- "Go Daddy" é reconhecido como Go (`Medium`).
- Erros de digitação não são tolerados (ex.: "Xamarim").
- `Xamarin` é variante de .NET MAUI no `reference.json`, embora seja o produto antecessor.
- Todos os termos formam uma única expressão regular; o PCRE suporta um catálogo de até cerca de 4 vezes o tamanho atual (~350 tecnologias).
