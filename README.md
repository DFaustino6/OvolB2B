# OVOL B2B

API RESTful para gestão de catálogo de produtos, encomendas e clientes B2B.

---

## Stack

| Componente | Tecnologia |
|---|---|
| Backend | Laravel 12 (PHP 8.3) |
| Base de dados | MySQL 8.0 |
| Cache | Redis — tagged cache por produto |
| Autenticação | Laravel Sanctum (Bearer token) |
| Eventos em tempo real | Node.js + Socket.io + Redis pub/sub |
| Frontend demo | jQuery UI — SPA em Blade |
| Testes | PHPUnit com SQLite in-memory |

---

## Requisitos

- PHP 8.3 com extensões: `pdo_mysql`, `sqlite3`
- MySQL 8.0
- Redis 6
- Node.js 18+
- Composer 2

---

## Instalação

### 1. Instalar dependências

```bash
composer install
npm install --prefix socket-server
```

### 2. Configurar ambiente

```bash
cp .env.example .env
php artisan key:generate
```

Editar `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ovol_b2b
DB_USERNAME=root
DB_PASSWORD=your_password

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PREFIX=          # deixar vazio — obrigatório para pub/sub funcionar

CACHE_STORE=redis
QUEUE_CONNECTION=redis
```

### 3. Migrar e popular a base de dados

```bash
mysql -u root -p -e "CREATE DATABASE ovol_b2b;"
php artisan migrate --seed
```

Seeders criam:

| Utilizador | Email | Password | Empresa | Papel |
|---|---|---|---|---|
| Admin Backoffice | `admin@ovol.com` | `password` | — | — |
| João Silva | `customer1@ovol.com` | `password` | Gráfica Silva Lda | Admin da empresa |
| Maria Dourada | `customer2@ovol.com` | `password` | Papelaria Dourada SA | Admin da empresa |
| Carlos Moderno | `customer3@ovol.com` | `password` | Escritórios Modernos Lda | Admin da empresa |
| Ana Operadora | `member1@ovol.com` | `password` | Gráfica Silva Lda | Operador de Encomendas (orders.view/create/submit/cancel) |

> Empresas `Gráfica Silva` e `Papelaria Dourada` são criadas com `status = approved`.
> `Escritórios Modernos` é criada com `status = pending` para demonstrar o fluxo de aprovação.

### 4. Iniciar o servidor Laravel

```bash
php artisan serve
# API disponível em http://localhost:8000/api/v1
```

### 5. Iniciar o servidor Socket.io

```bash
cd socket-server && node server.js
# Socket.io disponível em http://localhost:3000
```

---

## API Docs (Swagger)

Com o servidor a correr, abrir:

```
http://localhost:8000/api-docs
```

A especificação OpenAPI completa está em `public/api-docs/openapi.yaml` e cobre todos os endpoints de clientes e de administração.

---

## Frontend Demo

| URL | Descrição |
|---|---|
| `http://localhost:8000/loja/login` | Portal do cliente |
| `http://localhost:8000/admin/login` | Backoffice de administração |

---

## Testes

```bash
php artisan test
```

> Requer `php8.3-sqlite3`: `apt-get install -y php8.3-sqlite3`

**26 testes · 51 assertions**

| Suite | Testes |
|---|---|
| `AuthTest` | Login, logout, me, token inválido |
| `ProductTest` | Listagem, filtros, preços B2B, criar/editar, cache |
| `OrderTest` | Criar, submeter, stock, transições de estado, cancelar, permissões |

---

## Base de Dados

```
admin_users

customers ──────────────── company_customer ──── companies ──── company_credits
    │                                                │
    │                                          company_roles
    │                                                │
    └── company_customer_roles ──────────── company_role_permissions
    │
  orders ──────── order_statuses
    │                   ▲
order_items       order_status_history
    │
products ──── price_list_items ──── customer_groups ──── companies
    │
product_images
    │
category_product
    │
categories

countries
```

---

## Arquitectura

### Repository Pattern

Cada modelo de domínio tem uma interface em `app/Repositories/Contracts/` e uma implementação Eloquent em `app/Repositories/`. Os controllers dependem sempre da interface, nunca da implementação concreta — o binding é feito em `AppServiceProvider`.

Vantagens neste projecto: os testes de feature usam SQLite in-memory sem alterar uma linha dos controllers; trocar Eloquent por outra camada de dados não toca nos controllers.

---

### Action Pattern

A lógica de negócio vive em `app/Actions/`, uma classe por operação. Os controllers são finos — validam, delegam numa Action e devolvem o Resource.

---

### Policies

As Policies em `app/Policies/` usam o hook `before()` para conceder todas as permissões a `AdminUser` sem duplicar lógica em cada método. Para utilizadores não-admin (customers), os métodos stub devolvem `false` — acesso negado por defeito até ser adicionada lógica de self-service.


| Policy | Modelo | Guards cobertos |
|---|---|---|
| `CompanyPolicy` | `Company` | Admin: tudo; Customer: negado |
| `CustomerPolicy` | `Customer` | Admin: tudo; Customer: negado |

---

## Notas de Implementação

- **Cache com tags** — `Cache::tags('products')` permite invalidar apenas os produtos sem limpar toda a cache Redis.
- **Stock** — coluna `qty` + `is_in_stock` nos produtos. `SELECT FOR UPDATE` em transação no submit impede sobrevenda em cenários concorrentes.
- **Estados em português** — tabela `order_statuses` com `status` (código) e `label` (nome PT), referenciada por FK em `orders` e `order_status_history`.
- **ForceJsonResponse** — middleware que força respostas JSON em todas as rotas da API, incluindo erros de validação.
- **Dual auth** — dois guards Sanctum independentes: `auth:sanctum` (tabela `customers`) e `auth:admin` (tabela `admin_users`). Tokens e sessões completamente separados.
- **Socket.io** — o servidor Node.js subscreve o canal Redis `order.status.updated` e faz broadcast via Socket.io para a room `customer.{id}`. O frontend atualiza o badge em tempo real sem recarregar a página. `REDIS_PREFIX=` deve estar vazio no `.env`.

---

## Alterações v2

### Empresa & Aprovação

- Campo `status` (`pending` / `approved` / `rejected`) adicionado às empresas.
- Clientes só conseguem fazer login se a empresa estiver `approved` — verificação no login e em cada pedido autenticado (`EnsureCompanyApproved` middleware).
- Backoffice permite aprovar/rejeitar empresas diretamente na listagem e no formulário de edição.
- Campo `admin_customer_id` na tabela `companies` — identifica o cliente que é o administrador da empresa.

### Sistema de Roles e Permissões (estilo Magento)

- Tabelas `company_roles`, `company_role_permissions` e `company_customer_roles`.
- Permissões disponíveis: `orders.view`, `orders.create`, `orders.submit`, `orders.cancel`, `company.users`.
- O admin da empresa tem sempre todas as permissões implicitamente, sem necessidade de role.
- O admin pode criar roles com permissões específicas e atribuí-las a membros da empresa.
- Utilizadores com permissão `company.users` podem gerir membros (convidar, remover, atribuir role).

### Gestão de Membros da Empresa (portal do cliente)

- Novo painel "Utilizadores" no portal do cliente, visível ao admin e a utilizadores com `company.users`.
- Convidar novo utilizador: cria conta, associa à empresa, atribui role e envia email com credenciais.
- Se o email já existir (utilizador removido e re-adicionado), associa à empresa sem criar nova conta.
- Remover membro: desassocia da empresa e remove todos os roles. O admin da empresa não pode ser removido.

### Tier Prices (Preços por Grupo)

- Tabela `price_list_items` (produto + grupo de cliente + preço).
- Criação e edição de produtos incluem gestão de tier prices via modal.
- Endpoint `PUT /admin/products/{id}/prices` substitui todos os preços de uma vez (delete + recreate).
- Clientes vêem o preço do seu grupo; fallback para `base_price` se não existir tier price.

### Grupos de Cliente

- CRUD completo no backoffice (`/admin/customer-groups`).
- Proteção contra eliminação de grupos em uso por empresas.

### Produtos

- Campo `is_active` — toggle slider no backoffice. Só produtos ativos aparecem no catálogo de clientes.

### Backoffice (UI)

- Dashboard com KPIs: encomendas pendentes, total de clientes, total de produtos, receita do mês.
- Navegação separada para Produtos, Categorias e Grupos (era um único separador "Catálogo").
- Listagem de empresas com botões de aprovação/rejeição inline.
- Clientes: coluna de role removida, badge "Admin" calculado a partir de `admin_customer_id`.

### Portal do Cliente (UI)

- Navbar com categorias raiz dinâmicas (carregadas via API).
- Filtro de categorias no catálogo mostra apenas subcategorias da categoria selecionada na navbar.
- Página "A Minha Conta": sidebar vertical, info de empresa com estado de aprovação, edição de perfil e alteração de password.
- Encomendas: botão "Cancelar" visível em rascunhos; estado do botão "Submeter" reposto corretamente após sucesso ou erro.
- Socket.io: estado das encomendas atualiza em tempo real quando o admin muda o estado no backoffice.

### `PATCH /me`

- Novo endpoint para o cliente atualizar o próprio perfil (nome, email, password).
- Requer `current_password` para alterar a password.

---

## Funcionalidades Futuras

### Catálogo — Página de Produto

- Página de detalhe de produto (`/loja/produtos/{id}`) com galeria de imagens, descrição completa, stock disponível e preço do grupo.
- Botão "Adicionar ao carrinho" diretamente na página de detalhe.
- Links de produto clicáveis na listagem do catálogo.

### Carinho

- Carrinho persistente acessível em qualquer página do portal.
- Adição de produtos sem sair da página; atualização de quantidades e remoção de linhas inline.

### Checkout — Morada de Entrega

- Tabela `customer_addresses` para guardar moradas reutilizáveis por cliente que são partilhadas por toda a empresa.
- No checkout, o cliente selecciona uma morada guardada.

### Checkout — Método de Pagamento

- Selecção de método de pagamento: transferência bancária, débito directo, crédito da empresa.
- Para crédito da empresa, validar limite disponível antes de confirmar.

### Checkout — Método de Envio

- Selecção de método de envio com custo associado.
