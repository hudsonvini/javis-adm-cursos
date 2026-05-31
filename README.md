# Javis ADM Cursos

Customizações de **Moodle 5.0** para a área acadêmica da **Javis Game Academy** — um
*child theme* do Boost com a identidade visual da marca e scripts de provisionamento
idempotentes para estrutura, papéis, matrícula, frequência, gradebook e formulários.

> Não altera o core do Moodle. Todo o código vive no tema (`theme/javis`) e em scripts
> CLI que usam apenas APIs públicas do Moodle.

## Requisitos

- Moodle **5.0+** (testado em 5.0.7)
- PHP **8.2+**
- Plugin **[mod_attendance](https://moodle.org/plugins/mod_attendance)** (frequência) —
  branch `MOODLE_500_STABLE`

## Estrutura

```
theme/javis/      Child theme do Boost (dark, gold/roxo, Syne + Bai Jamjuree, faixa rainbow)
scripts/          Scripts CLI idempotentes de provisionamento (dev → produção)
docs/             Auditoria técnica de UI
```

## Identidade visual (tokens principais)

| Token | Valor |
|---|---|
| Primária (CTAs) | `#f4d03f` (gold) |
| Secundária / acento | `#7f3dff` (roxo) · `#d660ff` (magenta) |
| Fundo base | `#09030f` |
| Texto | `#f4efe9` / `#fff2df` |
| Títulos | **Syne** (self-hosted) |
| Corpo / UI | **Bai Jamjuree** (self-hosted) |

Os tokens são aplicados em `theme/javis/scss/pre.scss` (variáveis Bootstrap, com `!default`)
e `theme/javis/scss/post.scss` (camada de identidade pós-Bootstrap). Detalhes da varredura
de componentes em [docs/ui-audit.md](docs/ui-audit.md).

## Instalação do tema

1. Copie `theme/javis/` para `<moodle>/theme/javis/`.
2. Como admin, acesse **Administração do site → Notificações** (instala o plugin), ou via CLI:
   ```bash
   php admin/cli/upgrade.php --non-interactive
   ```
3. Aplique o tema: **Aparência → Temas → Seletor de temas → Javis** (ou
   `php admin/cli/cfg.php --name=theme --set=javis`).
4. Idioma padrão pt-BR: `php admin/cli/cfg.php --name=lang --set=pt_br`.
5. Após editar SCSS: `php admin/cli/build_theme_css.php --themes=javis` e **Purgar caches**.

## Scripts de provisionamento

Idempotentes (verificam existência antes de criar). Rode da raiz da instância Moodle ou
ajuste o caminho do `config.php` no topo de cada script.

| Script | O que faz |
|---|---|
| `javis-provision.php` | 4 trilhas (categorias), cursos-turma, campos de perfil (aluno/professor), papel **Responsável** (CONTEXT_USER), métodos de matrícula |
| `javis-add-mentees-block.php` | Adiciona o bloco **Tutorados** ao Dashboard padrão |
| `javis-phase3.php` | **Frequência** (Attendance) + sessões, **Feedback** (avaliação), **Plano de aula** (Page restrita a professores), categoria de gradebook |
| `javis-demo-users.php` | Usuários de demonstração (professor, aluno/filho, responsável) e vínculo responsável↔filho |
| `javis-reset-admin.php` | Reseta a senha do administrador |

### Senhas (não versionadas)

Os scripts que definem senha leem de variável de ambiente; sem ela usam o placeholder
`CHANGE_ME`:

```bash
JAVIS_ADMIN_PASS="suaSenhaForte" php scripts/javis-reset-admin.php
JAVIS_DEMO_PASS="suaSenhaForte"  php scripts/javis-demo-users.php
```

## Observações para produção

- Os scripts são para **desenvolvimento/provisionamento inicial** — revise antes de usar em produção.
- Configure SMTP para os e-mails de matrícula.
- O papel "só professor" do Plano de aula usa `mod/page:view = PROHIBIT` (PREVENT seria
  anulado pelo papel "usuário autenticado").

---

Licença: o tema e os scripts seguem a **GNU GPL v3+** (compatível com o Moodle).
