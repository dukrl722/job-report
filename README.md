# Job Filter

[English](#english) | [Português](#português)

## English

A **PHP 8.5** command-line tool that reads job posting spreadsheets (`.xlsx`) exported from LinkedIn and Glassdoor, detects the technologies mentioned in each description and ranks the most requested **languages** and **frameworks**.

```text
$ bin/job-filter datasets --limit=3
Analyzed job descriptions: 2431
Duplicate job descriptions skipped: 112
Minimum confidence: medium

Top 3 languages
  1. JavaScript  1204
  2. Java         987
  3. Python       812

Top 3 frameworks
  1. React    701
  2. Node.js  644
  3. Angular  402
```

> The numbers above are illustrative; the output format is the real one.

### Contents

- [Getting started](#getting-started)
- [CLI usage](#cli-usage)
- [How it works](#how-it-works)
- [Technology catalog](#technology-catalog)
- [Architecture](#architecture)
- [Quality and tests](#quality-and-tests)
- [PHP configuration](#php-configuration)
- [Further documentation](#further-documentation)

### Getting started

#### Requirements

| Option     | Requirements                                                                |
|------------|-----------------------------------------------------------------------------|
| Docker     | Docker with Docker Compose                                                  |
| Local PHP  | PHP 8.5+, extensions `zip`, `mbstring`, `simplexml` and `libxml`; Composer 2.x |

#### With Docker (recommended)

`compose.yaml` uses the `dev` stage of the `Dockerfile` (PHP 8.5 CLI Alpine, with PCOV and Xdebug) and mounts the project at `/app`.

1. Build the image:

   ```bash
   docker compose build
   ```

2. Install the dependencies:

   ```bash
   docker compose run --rm app composer install
   ```

3. Build the ranking from the datasets shipped with the repository:

   ```bash
   docker compose run --rm app php bin/job-filter datasets
   ```

To debug with Xdebug, set the mode through the `XDEBUG_MODE` variable (the client points to `host.docker.internal`):

```bash
XDEBUG_MODE=debug docker compose run --rm app php bin/job-filter datasets
```

#### With local PHP

```bash
composer install
```

```bash
php bin/job-filter datasets
```

#### Production image

The `prod` stage installs only production dependencies, generates an authoritative classmap autoloader and enables OPcache and JIT:

```bash
docker build --target prod -t job-filter .
```

```bash
docker run --rm -v "$PWD/datasets:/data" job-filter php bin/job-filter /data
```

### CLI usage

```text
bin/job-filter <dataset.xlsx|directory>... [--limit=10] [--min-confidence=medium]
```

| Argument / option         | Description                                                                         | Default  |
|---------------------------|-------------------------------------------------------------------------------------|----------|
| `<dataset.xlsx>`          | One or more spreadsheets. Can be combined with directories.                         | —        |
| `<directory>`             | Uses every `*.xlsx` file in the directory (not recursive).                          | —        |
| `--limit=N`               | Number of items in each ranking. Positive integer.                                  | `10`     |
| `--min-confidence=LEVEL`  | Minimum confidence for a match to be counted: `high`, `medium` or `low`.            | `medium` |

Examples:

```bash
php bin/job-filter datasets/develop_linkedin_dataset.xlsx datasets/develop_glassdoor_dataset.xlsx --limit=20
```

```bash
php bin/job-filter datasets --min-confidence=high
```

#### Output and exit codes

- The ranking is written to `STDOUT`; error messages go to `STDERR`.
- Exit code `0` on success and `1` on error (invalid option, unreadable file, missing column, directory without `.xlsx` files or invalid `reference.json`).

#### Expected spreadsheet format

- An `.xlsx` file whose **first worksheet** (`xl/worksheets/sheet1.xml`) has the headers in the first row.
- The job text is read from the `Job_description` column; if it does not exist, from the `Job_intro` column.
- Empty cells are skipped. The file's XML is read directly, without third-party libraries (only `ext-zip` and `ext-simplexml`).

The sample datasets live in [`datasets/`](datasets).

### How it works

1. **Reading**: each spreadsheet becomes a `JobDescriptionSource`; several sources are combined into a `CompositeJobDescriptionSource`.
2. **Deduplication**: identical descriptions (`xxh128` hash) are counted only once and reported as `Duplicate job descriptions skipped`.
3. **Extraction**: `CatalogTechnologyExtractor` compiles the whole catalog into a single Unicode regular expression and looks for technology names and variants in each description.
4. **Confidence**: each match gets a confidence level and is counted only if it reaches the requested minimum.
5. **Ranking**: each technology counts at most once per job posting. The result is sorted by number of postings (ties broken by name) and split into languages and frameworks.

#### Confidence levels

| Level    | When it is assigned                                                                                        |
|----------|------------------------------------------------------------------------------------------------------------|
| `high`   | Unambiguous term, or ambiguous term followed by a suffix (e.g. `Go 1.22`, `Rust 2021`).                    |
| `medium` | Ambiguous term written exactly as in the catalog (e.g. `Go`).                                               |
| `low`    | Ambiguous alias of up to 2 characters (`RS`, `TS`, `CS`...) or ambiguous term spelled differently from the catalog. |

Measured on the Glassdoor developer dataset: precision of ≈ 100% for `high`, ≈ 99% for `medium` and ≈ 29% for `low`. That is why the default is `medium`; use `low` only when missing a technology is worse than a false positive. Details (in Portuguese) in [docs/margem-de-erro.md](docs/margem-de-erro.md).

#### Matching rules

- Separators between name parts are tolerated (`Java Script`, `Type Script`, `VB .NET`).
- Version suffixes and `.js`/`js` are accepted (`React 18`, `Vue.js`, `PHP8`).
- Single-letter names (`C`, `R`) do not match when glued to a dot (`V.R.`, `R.` as an abbreviation) or followed by `/ ` (`C/` meaning "with" in Portuguese).
- Terms listed in `excludes` cancel the match (e.g. `Lua de Mel` does not count as Lua; `AngularJS` does not count as Angular).

### Technology catalog

The recognized technologies are in [`reference.json`](reference.json) (88 entries: 36 languages and 52 frameworks). Each item has this shape:

```json
{
  "name": "Go",
  "type": "language",
  "variants": ["Golang", "Go lang"],
  "ambiguous": ["Go"],
  "excludes": [],
  "note": "Optional free text"
}
```

| Field       | Required | Description                                                          |
|-------------|----------|----------------------------------------------------------------------|
| `name`      | yes      | Canonical name shown in the ranking.                                 |
| `type`      | yes      | `language` or `framework`.                                           |
| `variants`  | no       | Alternative spellings and aliases.                                   |
| `ambiguous` | no       | Terms (name or variants) that may mean something else in the text.  |
| `excludes`  | no       | Expressions that must not be recognized as the technology.           |
| `note`      | no       | Note for catalog maintainers; ignored by the code.                   |

The catalog is validated when the CLI starts; an invalid format exits with code `1`. Since all terms form a single regex, PCRE supports a catalog up to about 4 times the current size.

### Architecture

The code follows clean architecture layers, checked automatically by Deptrac ([`deptrac.yaml`](deptrac.yaml)):

```text
src/
├── Domain/Technology        # Technology, TechnologyCatalog, Confidence, CatalogTechnologyExtractor
├── Application/Ranking      # RankTechnologies (use case), JobDescriptionSource, TechnologyRanking
├── Infrastructure/
│   ├── Dataset              # .xlsx reading (XlsxJobDescriptionSource and factory)
│   └── Technology           # JsonTechnologyCatalogLoader (reference.json)
└── Interface/Cli            # RankTechnologiesCommand (argument parsing and rendering)
bin/job-filter               # Entry point: wires the dependencies and runs the command
```

| Layer          | May depend on                            |
|----------------|------------------------------------------|
| Domain         | nothing                                  |
| Application    | Domain, PSR                              |
| Infrastructure | Domain, Application, PSR                 |
| Interface      | Domain, Application, Infrastructure, PSR |

The project has no production dependencies beyond PHP and its native extensions.

#### Conventions

The full rules are in the [project constitution](constitution.md) (in Portuguese). In short:

- All code in English, without explanatory comments, with `declare(strict_types = 1);`.
- Immutable (`readonly`) domain objects and errors signaled by specific exceptions.
- PHP 8.5 features: pipe operator (`|>`), `#[\NoDiscard]`, `#[\Override]`, `clone` with properties.
- Mandatory TDD and Conventional Commits.

### Quality and tests

Every command below can be run locally (`composer <script>`) or in the container (`docker compose run --rm app composer <script>`).

| Command                  | What it does                                                                  |
|--------------------------|-------------------------------------------------------------------------------|
| `composer test`          | PHPUnit (`Unit` and `Feature` suites, random order).                          |
| `composer test:coverage` | Tests with coverage (Clover in `var/coverage`), requiring at least 80%.        |
| `composer infection`     | Mutation testing on the domain; minimum MSI of 80%.                           |
| `composer stan`          | PHPStan at level `max` with strict rules and disallowed calls.                |
| `composer arch`          | Deptrac: validates dependencies between layers.                               |
| `composer cs:check`      | PHP-CS-Fixer in `--dry-run` mode (PER Coding Style 3.0).                      |
| `composer cs:fix`        | Applies the style fixes.                                                      |
| `composer rector:check`  | Rector in `--dry-run` mode (PHP 8.5 set).                                     |
| `composer rector:fix`    | Applies the Rector refactorings.                                              |
| `composer qa`            | Composer validation and audit, style, PHPStan, Rector, Deptrac and tests.     |

Coverage and Infection need a coverage driver; the `dev` image already ships with PCOV enabled.

```bash
docker compose run --rm app composer qa
```

```bash
docker compose run --rm app composer test:coverage
```

```bash
docker compose run --rm app composer infection
```

#### Test layout

```text
tests/
├── Unit/       # Domain and application, no I/O
├── Feature/    # .xlsx reading, catalog loading and the CLI end to end
├── Fixtures/   # Reduced catalog for the tests
└── Support/    # Workbook: builds .xlsx spreadsheets at test time
```

### PHP configuration

| File                                                       | Environment | Highlights                                                                     |
|------------------------------------------------------------|-------------|--------------------------------------------------------------------------------|
| [`docker/php/production.ini`](docker/php/production.ini)   | all         | `display_errors` off, logs to `stderr`, fatal error backtraces, OPcache and `tracing` JIT. |
| [`docker/php/development.ini`](docker/php/development.ini) | `dev`       | Shows errors, disables JIT, enables PCOV and leaves Xdebug on demand (`trigger`). |

### Further documentation

- [constitution.md](constitution.md): project principles and quality gates (Portuguese).
- [docs/margem-de-erro.md](docs/margem-de-erro.md): extraction precision measurement, decisions and known limitations (Portuguese).

---

## Português

Ferramenta de linha de comando em **PHP 8.5** que lê planilhas de vagas (`.xlsx`) exportadas de LinkedIn e Glassdoor, identifica as tecnologias citadas em cada descrição e gera um ranking das **linguagens** e **frameworks** mais pedidos.

```text
$ bin/job-filter datasets --limit=3
Analyzed job descriptions: 2431
Duplicate job descriptions skipped: 112
Minimum confidence: medium

Top 3 languages
  1. JavaScript  1204
  2. Java         987
  3. Python       812

Top 3 frameworks
  1. React    701
  2. Node.js  644
  3. Angular  402
```

> Os números acima são ilustrativos; o formato da saída é o real.

### Sumário

- [Como executar](#como-executar)
- [Uso da CLI](#uso-da-cli)
- [Como funciona](#como-funciona)
- [Catálogo de tecnologias](#catálogo-de-tecnologias)
- [Arquitetura](#arquitetura)
- [Qualidade e testes](#qualidade-e-testes)
- [Configuração do PHP](#configuração-do-php)
- [Documentação adicional](#documentação-adicional)

### Como executar

#### Requisitos

| Opção          | Requisitos                                                                     |
|----------------|--------------------------------------------------------------------------------|
| Docker         | Docker com Docker Compose                                                      |
| PHP local      | PHP 8.5+, extensões `zip`, `mbstring`, `simplexml` e `libxml`; Composer 2.x    |

#### Com Docker (recomendado)

O `compose.yaml` usa o estágio `dev` do `Dockerfile` (PHP 8.5 CLI Alpine, com PCOV e Xdebug) e monta o projeto em `/app`.

1. Construa a imagem:

   ```bash
   docker compose build
   ```

2. Instale as dependências:

   ```bash
   docker compose run --rm app composer install
   ```

3. Gere o ranking a partir dos datasets incluídos no repositório:

   ```bash
   docker compose run --rm app php bin/job-filter datasets
   ```

Para depurar com Xdebug, ative o modo pela variável `XDEBUG_MODE` (o cliente aponta para `host.docker.internal`):

```bash
XDEBUG_MODE=debug docker compose run --rm app php bin/job-filter datasets
```

#### Com PHP local

```bash
composer install
```

```bash
php bin/job-filter datasets
```

#### Imagem de produção

O estágio `prod` instala apenas as dependências de produção, gera um autoload com classmap autoritativo e habilita OPcache e JIT:

```bash
docker build --target prod -t job-filter .
```

```bash
docker run --rm -v "$PWD/datasets:/data" job-filter php bin/job-filter /data
```

### Uso da CLI

```text
bin/job-filter <dataset.xlsx|diretório>... [--limit=10] [--min-confidence=medium]
```

| Argumento / opção        | Descrição                                                                                       | Padrão   |
|--------------------------|-------------------------------------------------------------------------------------------------|----------|
| `<dataset.xlsx>`         | Uma ou mais planilhas. Podem ser combinadas com diretórios.                                     | —        |
| `<diretório>`            | Usa todos os arquivos `*.xlsx` do diretório (sem recursão).                                     | —        |
| `--limit=N`              | Quantidade de itens em cada ranking. Inteiro positivo.                                          | `10`     |
| `--min-confidence=NÍVEL` | Confiança mínima de uma ocorrência para ser contada: `high`, `medium` ou `low`.                 | `medium` |

Exemplos:

```bash
php bin/job-filter datasets/develop_linkedin_dataset.xlsx datasets/develop_glassdoor_dataset.xlsx --limit=20
```

```bash
php bin/job-filter datasets --min-confidence=high
```

#### Saída e códigos de retorno

- O ranking é escrito em `STDOUT`; mensagens de erro vão para `STDERR`.
- Código `0` em caso de sucesso e `1` em caso de erro (opção inválida, arquivo ilegível, coluna ausente, diretório sem `.xlsx` ou `reference.json` inválido).

#### Formato esperado das planilhas

- Arquivo `.xlsx` cuja **primeira planilha** (`xl/worksheets/sheet1.xml`) tem os cabeçalhos na primeira linha.
- O texto da vaga é lido da coluna `Job_description`; se ela não existir, da coluna `Job_intro`.
- Células vazias são ignoradas. A leitura é feita diretamente do XML do arquivo, sem bibliotecas de terceiros (apenas `ext-zip` e `ext-simplexml`).

Os datasets de exemplo ficam em [`datasets/`](datasets).

### Como funciona

1. **Leitura**: cada planilha vira uma `JobDescriptionSource`; várias fontes são combinadas em uma `CompositeJobDescriptionSource`.
2. **Deduplicação**: descrições idênticas (hash `xxh128`) são contadas uma única vez e reportadas como `Duplicate job descriptions skipped`.
3. **Extração**: o `CatalogTechnologyExtractor` compila todo o catálogo em uma única expressão regular Unicode e procura nomes e variantes das tecnologias em cada descrição.
4. **Confiança**: cada ocorrência recebe um nível de confiança e só é contada se atingir o mínimo pedido.
5. **Ranking**: cada tecnologia conta no máximo uma vez por vaga. O resultado é ordenado por número de vagas (desempate por nome) e separado em linguagens e frameworks.

#### Níveis de confiança

| Nível    | Quando é atribuído                                                                                         |
|----------|------------------------------------------------------------------------------------------------------------|
| `high`   | Termo não ambíguo, ou termo ambíguo acompanhado de sufixo (ex.: `Go 1.22`, `Rust 2021`).                  |
| `medium` | Termo ambíguo escrito exatamente como no catálogo (ex.: `Go`).                                              |
| `low`    | Alias ambíguo de até 2 caracteres (`RS`, `TS`, `CS`...) ou termo ambíguo com grafia diferente da catalogada. |

Medição sobre o dataset de desenvolvedores do Glassdoor: precisão de ≈ 100% em `high`, ≈ 99% em `medium` e ≈ 29% em `low`. Por isso o padrão é `medium`; use `low` apenas quando perder uma tecnologia for pior que um falso positivo. Detalhes em [docs/margem-de-erro.md](docs/margem-de-erro.md).

#### Regras de reconhecimento

- Separadores entre partes do nome são tolerados (`Java Script`, `Type Script`, `VB .NET`).
- Sufixos de versão e `.js`/`js` são aceitos (`React 18`, `Vue.js`, `PHP8`).
- Nomes de uma letra (`C`, `R`) não casam colados a ponto (`V.R.`, `R.` de Rua) nem seguidos de `/ ` (`C/` = "com").
- Termos listados em `excludes` anulam o casamento (ex.: `Lua de Mel` não conta como Lua; `AngularJS` não conta como Angular).

### Catálogo de tecnologias

As tecnologias reconhecidas ficam em [`reference.json`](reference.json) (88 entradas: 36 linguagens e 52 frameworks). Cada item segue o formato:

```json
{
  "name": "Go",
  "type": "language",
  "variants": ["Golang", "Go lang"],
  "ambiguous": ["Go"],
  "excludes": [],
  "note": "Texto livre opcional"
}
```

| Campo       | Obrigatório | Descrição                                                                    |
|-------------|-------------|------------------------------------------------------------------------------|
| `name`      | sim         | Nome canônico exibido no ranking.                                            |
| `type`      | sim         | `language` ou `framework`.                                                   |
| `variants`  | não         | Grafias alternativas e aliases.                                              |
| `ambiguous` | não         | Termos (nome ou variantes) que podem ter outro significado no texto.         |
| `excludes`  | não         | Expressões que não devem ser reconhecidas como a tecnologia.                 |
| `note`      | não         | Observação para quem mantém o catálogo; ignorada pelo código.                |

O catálogo é validado ao iniciar a CLI; um formato inválido encerra o programa com código `1`. Como todos os termos formam uma única regex, o PCRE suporta um catálogo de até cerca de 4 vezes o tamanho atual.

### Arquitetura

O código segue camadas de arquitetura limpa, verificadas automaticamente pelo Deptrac ([`deptrac.yaml`](deptrac.yaml)):

```text
src/
├── Domain/Technology        # Technology, TechnologyCatalog, Confidence, CatalogTechnologyExtractor
├── Application/Ranking      # RankTechnologies (caso de uso), JobDescriptionSource, TechnologyRanking
├── Infrastructure/
│   ├── Dataset              # Leitura de .xlsx (XlsxJobDescriptionSource e factory)
│   └── Technology           # JsonTechnologyCatalogLoader (reference.json)
└── Interface/Cli            # RankTechnologiesCommand (parsing de argumentos e renderização)
bin/job-filter               # Ponto de entrada: monta as dependências e executa o comando
```

| Camada         | Pode depender de                         |
|----------------|------------------------------------------|
| Domain         | nada                                     |
| Application    | Domain, PSR                              |
| Infrastructure | Domain, Application, PSR                 |
| Interface      | Domain, Application, Infrastructure, PSR |

O projeto não tem dependências de produção além do PHP e das extensões nativas.

#### Convenções

As regras completas estão na [constituição do projeto](constitution.md). Em resumo:

- Todo o código em inglês, sem comentários explicativos, com `declare(strict_types = 1);`.
- Objetos de domínio imutáveis (`readonly`) e erros sinalizados por exceções específicas.
- Recursos do PHP 8.5: operador pipe (`|>`), `#[\NoDiscard]`, `#[\Override]`, `clone` com propriedades.
- TDD obrigatório e Conventional Commits.

### Qualidade e testes

Todos os comandos abaixo podem ser executados localmente (`composer <script>`) ou no container (`docker compose run --rm app composer <script>`).

| Comando                 | O que faz                                                                    |
|-------------------------|------------------------------------------------------------------------------|
| `composer test`         | PHPUnit (suítes `Unit` e `Feature`, ordem aleatória).                        |
| `composer test:coverage`| Testes com cobertura (Clover em `var/coverage`) e exige no mínimo 80%.       |
| `composer infection`    | Testes de mutação no domínio; MSI mínimo de 80%.                             |
| `composer stan`         | PHPStan no nível `max` com strict rules e chamadas proibidas.                |
| `composer arch`         | Deptrac: valida as dependências entre camadas.                               |
| `composer cs:check`     | PHP-CS-Fixer em modo `--dry-run` (PER Coding Style 3.0).                      |
| `composer cs:fix`       | Aplica as correções de estilo.                                               |
| `composer rector:check` | Rector em modo `--dry-run` (set PHP 8.5).                                    |
| `composer rector:fix`   | Aplica as refatorações do Rector.                                            |
| `composer qa`           | Validação e auditoria do Composer, estilo, PHPStan, Rector, Deptrac e testes. |

A cobertura e o Infection precisam de um driver de cobertura; a imagem `dev` já traz o PCOV habilitado.

```bash
docker compose run --rm app composer qa
```

```bash
docker compose run --rm app composer test:coverage
```

```bash
docker compose run --rm app composer infection
```

#### Estrutura dos testes

```text
tests/
├── Unit/       # Domínio e aplicação, sem I/O
├── Feature/    # Leitura de .xlsx, carga do catálogo e a CLI de ponta a ponta
├── Fixtures/   # Catálogo reduzido para os testes
└── Support/    # Workbook: gera planilhas .xlsx em tempo de teste
```

### Configuração do PHP

| Arquivo                                                  | Ambiente  | Destaques                                                                    |
|----------------------------------------------------------|-----------|------------------------------------------------------------------------------|
| [`docker/php/production.ini`](docker/php/production.ini) | todos     | `display_errors` desligado, logs em `stderr`, backtraces de erros fatais, OPcache e JIT `tracing`. |
| [`docker/php/development.ini`](docker/php/development.ini) | `dev`   | Exibe erros, desliga JIT, habilita PCOV e deixa o Xdebug sob demanda (`trigger`). |

### Documentação adicional

- [constitution.md](constitution.md): princípios e quality gates do projeto.
- [docs/margem-de-erro.md](docs/margem-de-erro.md): medição de precisão da extração, decisões tomadas e limitações conhecidas.
