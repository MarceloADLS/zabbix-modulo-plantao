# Módulo de Plantão (PostgreSQL) — Zabbix 7.4

Módulo customizado para o frontend do Zabbix 7.4 que serve como fonte única da verdade visual para a monitoração: o time de monitoração usa este módulo para consultar o calendário de plantão, adicionar, alterar ou remover os plantonistas (Principal e Reserva) de cada dia do mês, e gerenciar os telefones de contato de cada técnico.

O módulo é isolado por equipe através dos Grupos de Usuários nativos do Zabbix (`usrgrp`), e roda nativamente sobre **PostgreSQL** — sem dependências de automações externas ou integrações de discagem.

---

## 🚀 Funcionalidades

* **Filtro por equipe** — cada calendário e cada lista de telefones é isolada por Grupo de Usuários do Zabbix.
* **Escala flexível por dia** — adicionar, alterar ou remover o plantonista (Principal ou Reserva) de um dia específico.
* **Escala em massa por semana** — replica a dupla de técnicos (Principal + Reserva) de segunda a domingo com um clique.
* **Remoção individual** — botão `[x]` em cada dia do calendário remove a escala daquele dia.
* **Telefones por técnico** — cada usuário do grupo tem um telefone de contato cadastrado, exibido no calendário junto ao nome do plantonista escalado.
* **Histórico de alterações** — toda inclusão, alteração e remoção na escala ou nos telefones fica registrada (quem, quando, valor anterior e valor novo) e pode ser consultada em **Plantão → Histórico**.

Este módulo **não** dispara ligações, não integra com discadores e não altera media types do Zabbix. O escopo é estritamente salvar dados no banco e exibir a tela.

---

## 📋 Requisitos

* **Zabbix:** 7.4.x (frontend PHP) — testado no Zabbix **7.4.13**
* **Banco de dados:** PostgreSQL 13+
* **PHP:** 8.2 ou superior (compatível com o Zabbix 7.4)
* **Permissões:** usuário com perfil de Admin ou Super Admin no Zabbix (ver [Escopo e permissões](#-escopo-e-permissões)).

---

## 🛠️ Estrutura de banco de dados (PostgreSQL)

O módulo utiliza três tabelas customizadas no banco do Zabbix:

| Tabela | Conteúdo |
|---|---|
| `module_plantao_phones` | Telefone de contato por técnico (`userid`). |
| `module_plantao_schedule` | Escala: um registro por time / dia / papel (principal ou reserva). |
| `module_plantao_audit` | Histórico de alterações, **somente inserção** (UPDATE, DELETE e TRUNCATE são bloqueados por trigger). |

**O Zabbix não cria essas tabelas automaticamente.** A classe `CModule` do Zabbix 7.4 não possui hooks de instalação ou remoção, então habilitar o módulo não executa nenhum DDL. O arquivo [`install.sql`](install.sql) é a **única fonte do DDL** e precisa ser executado **antes** de habilitar o módulo. Ele é idempotente: pode ser executado novamente com segurança (inclusive para atualizar uma instalação anterior).

### Sobre os `UPSERT`s

O PostgreSQL não possui o comando `REPLACE INTO` do MySQL. As gravações do módulo usam `INSERT ... ON CONFLICT ... DO UPDATE`:

* **Escala** (`PlantaoSave.php`) — conflito tratado na chave única `(usrgrpid, schedule_date, role_type)`.
* **Telefones** (`PhonesSave.php`) — conflito tratado na chave única `userid` (um telefone por técnico).

Cada gravação e o respectivo registro de histórico são feitos na mesma transação. Todos os valores usados nas consultas são passados pela função nativa `zbx_dbstr()` do Zabbix.

---

## 📦 Instalação

1. **Crie as tabelas** executando o `install.sql` no banco do Zabbix, com o mesmo usuário/role usado pelo frontend:
   ```bash
   psql -h <host> -U <usuario_zabbix> -d <banco_zabbix> -f install.sql
   ```
2. **Copie o módulo** para o diretório de módulos do frontend, na pasta `plantao/`:
   ```
   /usr/share/zabbix/ui/modules/plantao/
   ```
3. Acesse a interface web do Zabbix como **Super Admin**.
4. Vá em **Administration → General → Modules** e clique em **Scan directory**.
5. Localize **Módulo de Plantão (PostgreSQL)** na lista e clique em **Enable**.
6. O menu **Plantão** aparecerá na barra lateral esquerda, com os submenus **Escala**, **Telefones** e **Histórico**.

### Atualizando de uma versão anterior

Rode o `install.sql` novamente: ele cria a tabela de histórico e remove o índice redundante `idx_module_plantao_schedule_group_date`, sem tocar nos dados existentes.

---

## 🗑️ Remoção

Desabilitar ou remover o módulo **não** apaga as tabelas. Para remover completamente:

1. Em **Administration → General → Modules**, clique em **Disable** no módulo.
2. Remova a pasta `/usr/share/zabbix/ui/modules/plantao/`.
3. Em **Administration → General → Modules**, clique em **Scan directory** para o módulo sair da lista.
4. (Opcional — **apaga os dados definitivamente**) Remova as tabelas com o [`uninstall.sql`](uninstall.sql):
   ```bash
   psql -h <host> -U <usuario_zabbix> -d <banco_zabbix> -f uninstall.sql
   ```

---

## 📝 Como utilizar

1. **Cadastrar telefones:** acesse **Plantão → Telefones**, selecione o time no filtro superior e informe o telefone de cada técnico listado. O telefone fica vinculado ao `userid` do técnico e aparece automaticamente no calendário sempre que ele estiver escalado.
2. **Planejar escala:** acesse **Plantão → Escala**, selecione o time. Clique no dia desejado no calendário e escolha o Técnico Principal e o Reserva no painel inferior. Só podem ser escalados membros do time selecionado.
3. **Salvar:** escolha entre aplicar a escala apenas para o dia selecionado (**Salvar Apenas Este Dia**) ou expandi-la para a semana inteira (**Salvar Semana Inteira**, de segunda a domingo).
4. **Remover:** para limpar o plantão de um dia específico, clique no botão `[x]` vermelho no canto superior direito do dia correspondente no calendário.
5. **Auditar:** acesse **Plantão → Histórico** para ver quem alterou a escala ou os telefones, quando, e quais eram os valores antes e depois.

---

## 🗂️ Estrutura do projeto

```
plantao/
├── Module.php                 # Registro do menu
├── manifest.json              # Definição do módulo e mapeamento de actions
├── install.sql                # DDL das tabelas (fonte única) — rodar antes de habilitar
├── uninstall.sql              # Remoção das tabelas (apaga os dados)
├── actions/
│   ├── PlantaoBase.php        # Base comum: permissões por time, histórico, redirect
│   ├── PlantaoList.php        # Carrega o calendário do mês/equipe selecionados
│   ├── PlantaoSave.php        # Grava a escala (dia ou semana) via INSERT ... ON CONFLICT
│   ├── PlantaoDelete.php      # Remove a escala de um dia específico
│   ├── PlantaoAudit.php       # Histórico de alterações
│   ├── PhonesList.php         # Carrega os telefones cadastrados dos técnicos da equipe
│   └── PhonesSave.php         # Grava o telefone do técnico via INSERT ... ON CONFLICT
├── views/
│   ├── plantao.list.php       # Tela do calendário mensal
│   ├── plantao.audit.php      # Tela do histórico
│   └── phones.list.php        # Tela de cadastro de telefones por técnico
└── assets/css/icon.css        # Ícone do menu lateral
```

---

## 🔒 Escopo e permissões

* Usuários do tipo **User** não acessam o módulo.
* **Super Admin** gerencia a escala, os telefones e o histórico de **todos** os times.
* **Admin** gerencia apenas os times (grupos de usuários) dos quais é **membro** — tanto pela interface quanto chamando as actions diretamente pela URL.
* Só é possível escalar, ou cadastrar telefone para, usuários que sejam membros do time selecionado.
* As actions que alteram dados (`plantao.save`, `plantao.delete`, `phones.save`) exigem o token CSRF do Zabbix (`_csrf_token`), gerado por action e enviado pelos formulários via `POST`. Requisições forjadas (ex.: um link ou `<img>` apontando para `plantao.delete`) são recusadas.
* O módulo não envia nem recebe dados de sistemas externos — toda a leitura e escrita é feita diretamente nas tabelas `module_plantao_*` do próprio banco do Zabbix.
