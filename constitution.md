<!--
Sync Impact Report
- Versão: 1.0.0 → 1.1.0 (MINOR: expansão material de orientação)
- Princípios modificados: I. PHP 8.5 Moderno e Idiomático
  - Adicionado: todo o código DEVE ser escrito em inglês.
  - Adicionado: o código NÃO DEVE conter comentários explicativos.
- Impacto no código existente (migrado):
  - Mensagens de exceção, saída de bin/coverage-check.php e mensagens do phpstan.neon traduzidas para inglês.
  - Nomes de testes, data providers e casos de teste traduzidos para inglês.
  - Comentários explicativos removidos de src/, tests/, bin/ e Dockerfile; regras antes comentadas passaram a ser expressas por nomes (isShortAlias, hasSuffix, SHORT_TERM_MAX_LENGTH).
- Interpretação aplicada:
  - Anotações de tipo em PHPDoc e a justificativa de `mixed` continuam, pois são exigidas pelo Princípio II.
  - Textos de vaga usados como entrada nos testes permanecem em português, pois são dados do domínio.
- Templates a revisar: plan-template.md, spec-template.md, tasks-template.md

Histórico
- 1.0.0 (2026-10-20): ratificação inicial (Princípios I a IX; Padrões Técnicos, Fluxo de Desenvolvimento, Governança).
-->

# Constituição do Job Filter

Este documento define os princípios inegociáveis que orientam a especificação, o planejamento e a implementação deste projeto em **PHP 8.5**. Toda spec, plano, tarefa e pull request DEVE estar em conformidade com ele. Em caso de conflito, esta constituição prevalece sobre qualquer outra prática ou convenção.

## Princípios Fundamentais

### I. PHP 8.5 Moderno e Idiomático

- Todo o código DEVE ser escrito em inglês, incluindo strings, variáveis, classes e afins.
- O projeto DEVE exigir `"php": "^8.5"` no `composer.json`. Código que dependa de comportamento depreciado no PHP 8.5 NÃO DEVE ser aceito.
- Recursos modernos da linguagem DEVEM ser preferidos quando melhorarem a clareza:
    - **Operador pipe (`|>`)** para encadear transformações lineares de dados, em vez de chamadas aninhadas.
    - **`clone` com propriedades** (`clone($obj, ['prop' => $valor])`) para implementar métodos *withers* em objetos imutáveis.
    - **`array_first()` / `array_last()`** em vez de `reset()`/`end()` ou `array_key_first()` com indexação manual.
    - **Extensão URI nativa** (`Uri\Rfc3986\Uri`, `Uri\WhatWg\Url`) em vez de `parse_url()` para parsing e validação de URLs.
    - **`#[\NoDiscard]`** em funções e métodos cujo valor de retorno nunca deve ser ignorado.
    - **Property hooks e visibilidade assimétrica** (PHP 8.4+) em vez de getters/setters triviais.
    - **`#[\Override]`** em todo método que sobrescreve um método da classe pai ou de interface.
- Recursos depreciados (ex.: operador backtick, casts não canônicos como `(boolean)`/`(integer)`, `__sleep()`/`__wakeup()` em código novo) NÃO DEVEM ser usados.
- O código NÃO DEVE conter comentários explicativos.

### II. Tipagem Estrita (INEGOCIÁVEL)

- Todo arquivo PHP DEVE começar com `declare(strict_types = 1);`.
- Todos os parâmetros, retornos e propriedades DEVEM ter tipos declarados. `mixed` só é permitido com justificativa em comentário.
- Tipos genéricos e formas de arrays DEVEM ser documentados via PHPDoc (`list<User>`, `array{id: int, name: string}`) e validados pela análise estática.
- Enums nativos DEVEM substituir constantes de classe usadas como conjuntos fechados de valores.

### III. Imutabilidade e Objetos de Valor

- Objetos de domínio DEVEM ser imutáveis por padrão, usando classes `readonly` e promoção de propriedades no construtor (incluindo propriedades promovidas `final` quando aplicável).
- Mutações DEVEM retornar novas instâncias via `clone` com propriedades.
- Conceitos de domínio (e-mail, dinheiro, CPF, identificadores) DEVEM ser modelados como objetos de valor que se autovalidam na construção. Tipos primitivos não devem circular soltos pelo domínio.

### IV. Test-First (INEGOCIÁVEL)

- O ciclo TDD é obrigatório: testes escritos → aprovados pelo responsável → falham (vermelho) → implementação (verde) → refatoração.
- Ferramenta padrão: **Pest** ou **PHPUnit 12+** (definir uma e mantê-la consistente).
- Cobertura mínima de linhas: **90%** no domínio e na camada de aplicação; **80%** no geral.
- Testes de mutação (**Infection**) DEVEM manter MSI ≥ 80% no código de domínio.
- Todo bug corrigido DEVE vir acompanhado de um teste de regressão.

### V. Análise Estática e Estilo Automatizados

- **PHPStan no nível `max`** (ou Psalm nível 1) DEVE passar sem erros. Baselines só são permitidas para código legado, nunca para código novo.
- O estilo de código DEVE seguir **PER Coding Style 3.0**, aplicado por PHP-CS-Fixer ou Laravel Pint.
- **Rector** DEVE ser configurado com o set de PHP 8.5 para manter o código atualizado.
- Nenhuma dessas verificações pode ser ignorada no CI.

### VI. Arquitetura Limpa e Separação de Responsabilidades

- O código DEVE ser organizado em camadas: **Domínio** → **Aplicação** → **Infraestrutura** → **Interface** (HTTP/CLI).
- O domínio NÃO DEVE depender de frameworks, ORM, HTTP ou banco de dados.
- Dependências DEVEM ser injetadas via construtor e tipadas por interfaces. Service locators e estado global (`static` mutável, superglobais fora da borda) são proibidos.
- Seguir os padrões PSR aplicáveis: PSR-4 (autoload), PSR-7/17 (HTTP), PSR-11 (container), PSR-3 (log), PSR-14 (eventos).
- Regras arquiteturais DEVEM ser verificadas automaticamente (Deptrac ou testes de arquitetura do Pest).

### VII. Segurança por Padrão

- Toda entrada externa DEVE ser validada na borda do sistema e convertida em objetos tipados.
- Consultas ao banco DEVEM usar prepared statements ou o query builder/ORM. Concatenação de SQL é proibida.
- Toda saída em HTML DEVE ser escapada pelo contexto adequado.
- Senhas DEVEM usar `password_hash()` com `PASSWORD_ARGON2ID` (ou o padrão atual do PHP).
- Segredos NUNCA DEVEM ser versionados; usar variáveis de ambiente ou um cofre de segredos.
- `composer audit` DEVE rodar no CI e bloquear o merge diante de vulnerabilidades conhecidas.

### VIII. Tratamento de Erros e Observabilidade

- Erros DEVEM ser sinalizados com exceções específicas do domínio, nunca com retornos `false`/`null` ambíguos.
- Exceções DEVEM ser capturadas apenas onde puderem ser tratadas de forma significativa; capturas silenciosas são proibidas.
- Logs DEVEM ser estruturados (JSON) via PSR-3, com ID de correlação por requisição.
- Em produção, `display_errors` DEVE estar desativado; os backtraces de erros fatais do PHP 8.5 DEVEM ser enviados aos logs.

### IX. Simplicidade e Desempenho Consciente

- YAGNI: não implementar o que não está na spec. Abstrações só se justificam com pelo menos dois casos de uso reais.
- OPcache e JIT DEVEM estar habilitados em produção, com preload configurado quando houver benefício medido.
- Otimizações de desempenho DEVEM ser baseadas em medição (Xdebug profiler, Blackfire, SPX), nunca em suposição.
- Toda nova dependência do Composer DEVE ser justificada no plano, considerando manutenção, licença e alternativas nativas.

## Padrões Técnicos

| Área                        | Padrão                                    |
|-----------------------------|-------------------------------------------|
| Linguagem                   | PHP 8.5, `strict_types=1`                 |
| Gerenciador de dependências | Composer 2.x, `composer.lock` versionado  |
| Testes                      | Pest ou PHPUnit 12+, Infection            |
| Análise estática            | PHPStan nível `max`                       |
| Estilo                      | PER Coding Style 3.0                      |
| Modernização                | Rector (set PHP 8.5)                      |
| Ambiente local              | Docker com a mesma imagem PHP de produção |
| Versionamento               | SemVer, Conventional Commits              |

## Fluxo de Desenvolvimento

1. **Especificação** (`/specify`): descreve o *quê* e o *porquê*, sem detalhes de implementação.
2. **Plano** (`/plan`): DEVE conter uma seção "Verificação da Constituição" confirmando conformidade com cada princípio. Violações exigem justificativa explícita na tabela de complexidade.
3. **Tarefas** (`/tasks`): testes vêm antes da implementação em cada tarefa.
4. **Implementação**: commits pequenos e atômicos.
5. **Pull request**: DEVE passar em todos os quality gates abaixo e ter ao menos uma revisão aprovada.

### Quality Gates do CI

- `composer validate --strict` e `composer audit`
- Estilo (PHP-CS-Fixer/Pint em modo `--dry-run`)
- PHPStan nível `max`
- Rector em modo `--dry-run`
- Testes com cobertura mínima atingida
- Infection com MSI mínimo atingido
- Verificação de arquitetura (Deptrac ou Pest Arch)

## Governança

- Esta constituição tem precedência sobre qualquer outra prática do projeto.
- Emendas DEVEM ser propostas via pull request, com justificativa, análise de impacto e plano de migração para o código existente.
- O versionamento desta constituição segue SemVer:
    - **MAJOR**: remoção ou redefinição incompatível de um princípio.
    - **MINOR**: adição de princípio ou seção, ou expansão material de orientação.
    - **PATCH**: esclarecimentos, correções de redação e ajustes sem mudança semântica.
- Toda revisão de código DEVE verificar a conformidade com esta constituição. Complexidade adicional DEVE ser justificada.
- A constituição DEVE ser revisada a cada nova versão menor do PHP para incorporar recursos novos e remover práticas depreciadas.

**Versão**: 1.1.0 | **Ratificada em**: 2026-10-20 | **Última alteração**: 2026-10-20
