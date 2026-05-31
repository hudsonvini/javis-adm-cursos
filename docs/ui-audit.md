# Javis — Varredura de componentes (correção visual antes da Fase 3)

Auditoria automatizada (cor de fundo + contraste via JS computado) em: perfil, dashboard,
calendário, página de curso, fórum (view), editar atividade (modedit/editor), Meus cursos,
Participantes. Cada item abaixo tem o seletor real medido e a correção.

## Decisões
- **Editor de texto (TinyMCE) PODE ficar branco** (decisão do dono — área de edição é
  "documento"). Não escurecer o `.tox-*`. Apenas, opcionalmente, uma borda dark sutil.

## Ofensores encontrados → correção (post.scss seção 15)

### A. Superfícies claras (devem ficar dark)
| Componente | Seletor medido | Antes | Correção |
|---|---|---|---|
| Cabeçalho de atividade | `.activity-header` | `#f8f9fa` | bg transparente/dark |
| Selects nativos | `select`, `.form-select`, `select.select`, `.custom-select` | `#e9ecef` | bg dark + texto claro + seta clara |
| Sticky footer de forms | `[data-region="sticky-footer"]`, `.fixed-bottom` | claro (botões 240,240,240) | bg dark |
| (Editor TinyMCE) | `.tox-*` | branco | **mantido claro (decisão)** |

### B. Alerts (Bootstrap claros → dark translúcido + borda colorida)
| Tipo | Seletor | Antes |
|---|---|---|
| Info | `.alert-info` (ex.: "Nenhum aviso publicado") | azul claro `#cce6ea` |
| Success/Warning/Danger/Secondary | `.alert-success/.alert-warning/.alert-danger/.alert-secondary` | claros |
→ Cada alert: fundo dark translúcido, borda na cor semântica, texto claro.

### C. Contraste / cores erradas
| Item | Seletor | Problema | Correção |
|---|---|---|---|
| Badge dourado | `.badge.bg-primary`, `.badge` gold | texto **branco** sobre gold | texto **preto** |
| Texto de categoria no card | `.dashboard-card .text-muted`, `.coursename` secundário | muito apagado | clarear (≥4.5:1) |
| Item ativo da navbar | `.navbar .nav-link.active` | creme `#fff2df` | **gold** (destaque) |
| Nomes de seção do curso | `.sectionname` | (já branco) | garantir claro |

### D. Cobertura defensiva (não deixar passar)
- `.list-group-item` claros, `.page-item .page-link` (paginação), `.breadcrumb`,
  `.modal/.popover` (já cobertos), tooltips (`.tooltip-inner`), `.card-footer`,
  `.table-active`, `.bg-body`, `.alert-link`.
- Re-checar `select` options e `.form-check-input`.

## Verificação
Re-auditar cada página com cache-bust: nenhuma superfície clara inesperada, badges com
texto preto, selects dark, alerts dark, nav ativo gold. Screenshots de fórum + modedit.
