---
description: Audita o projeto e gera TASKS.md (até 10 tarefas) e PRODUCTION_CHECKLIST.md, sem alterar código de produção.
---

Audite o projeto e gere o plano do night shift. Só pode criar ou sobrescrever `TASKS.md` e `PRODUCTION_CHECKLIST.md`, na raiz. Se já existir um `TASKS.md`, leve as tarefas `- [ ]` e `- [!]` ainda válidas para o novo.

## 1. Levantamento (só leitura, saída filtrada)
1. `CLAUDE.md`, seções úteis de `.cursor/rules/rules.mdc` e `docs/REGRAS_NEGOCIO.md`.
2. Estrutura de pastas, sem `vendor`, `node_modules`, `public/build` e `storage`.
3. Design system: `resources/css/custom.css`, `resources/js/Components`, `resources/js/Layouts`.
4. Configs: `composer.json`, `package.json`, `vite.config.js`, `tailwind.config.js`, `phpunit.xml`, `.env.example`, `.github/workflows`. Do `.env`, só os nomes das variáveis.
5. `git log --oneline -n 10` e `git status --short`.
6. Linha de base: suítes Unit e Feature, `php vendor/bin/pint --test`, `npm run build`, em paralelo.

Exploração ampla vai para subagentes. Confirme no código cada problema antes de virar tarefa; o que não confirmou não entra.

## 2. `TASKS.md`
No máximo 10 tarefas atômicas (um commit cada), na ordem de execução:
- Frente A: bugs, validações, segurança, performance e testes.
- Frente B: UI/UX, primeiro padrões globais de layout e componentes, depois no máximo 4 telas.
- Frente C: produção (env, páginas 404/403/500, logs, limpeza de debug e mocks, build limpo).

Prioridade: segurança, bugs críticos e produção; padrões globais; telas; testes e limpeza.

Cada tarefa em uma única linha:
`- [ ] [Camada: Backend|Frontend|Fullstack] [Tipo: Bug|Segurança|Produção|Performance|UI/UX|Teste] Descrição. Arquivos: ... Pronto quando: ...`

- Caminhos reais e critério verificável por comando ou leitura do diff.
- Nenhuma tarefa depende de outra que venha depois.
- Fora: mudança destrutiva de banco, nova migration que altere dados, decisão de negócio ambígua. Liste-as em `## Fora do night shift (decisão sua)`, sem usar `- [ ]`.
- No topo: data, linha de base com os nomes dos testes que já falham e legenda (`- [ ]` pendente, `- [x]` concluída, `- [!]` bloqueada).

## 3. `PRODUCTION_CHECKLIST.md`
Só pendências manuais do go-live: env reais (nomes, sem valores), chaves de API, DNS/SSL, backups, migrations em produção e o que mais exigir uma pessoa.

## 4. Resposta
Linha de base, tarefas em uma linha cada, itens fora do escopo e os comandos que o `/night-shift` vai precisar. Não inicie nenhuma tarefa.
