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

| Utilizador | Email | Password | Role |
|---|---|---|---|
| Admin | `admin@ovol.com` | `password` | admin |
| Customer One | `customer1@ovol.com` | `password` | customer (STANDARD) |
| Customer Two | `customer2@ovol.com` | `password` | customer (GOLD) |
| Customer Three | `customer3@ovol.com` | `password` | customer (STANDARD) |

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

## Frontend Demo

Abrir `http://localhost:8000` no browser.

- Login com email/password
- Tabela de encomendas com estado em português
- Clique numa encomenda para ver detalhe (itens + histórico de estados)
- Quando o admin atualiza um estado via API, o badge atualiza **em tempo real** via Socket.io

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
users ──────────────── customers ─────── customer_groups
                           │
                        orders ──────── order_statuses
                           │                   ▲
                      order_items        order_status_history
                           │
                        products ──────── price_list_items ── customer_groups
                           │
                     category_product
                           │
                        categories
```

---

## API Reference

**Base URL:** `http://localhost:8000/api/v1`

Todos os endpoints (exceto login) requerem:
```
Authorization: Bearer <token>
```

---

### Auth

---

#### `POST /auth/login`

Login. Retorna token Sanctum.

**Request body:**
```json
{
  "email": "admin@ovol.com",
  "password": "password"
}
```

**Response `200`:**
```json
{
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "Admin",
    "email": "admin@ovol.com",
    "role": "admin"
  }
}
```

**Response `401`** — credenciais inválidas:
```json
{ "message": "Invalid credentials." }
```

---

#### `POST /auth/logout` 

Invalida o token atual.

**Response `200`:**
```json
{ "message": "Logged out successfully." }
```

---

#### `GET /me` 

Dados do utilizador autenticado.

**Response `200`:**
```json
{
  "id": 1,
  "name": "Admin",
  "email": "admin@ovol.com",
  "role": "admin"
}
```

---

### Produtos

---

#### `GET /products` 

Lista paginada de produtos. Resultado cacheado 5 minutos no Redis por combinação de filtros.

**Query params:**

| Param | Tipo | Descrição |
|---|---|---|
| `sku` | string | Pesquisa parcial por SKU |
| `name` | string | Pesquisa parcial por nome |
| `category_id` | integer | Filtrar por categoria |
| `in_stock` | boolean | `true` / `false` |
| `per_page` | integer | Resultados por página (default: 15) |

**Response `200` — Admin** (vê `base_price` e todos os preços por grupo):
```json
{
  "data": [
    {
      "id": 1,
      "sku": "RESMA-A4-500",
      "name": "Resma A4 500 Folhas",
      "base_price": "4.00",
      "qty": 200,
      "is_in_stock": true,
      "prices": [
        { "group": "STANDARD", "price": "4.50" },
        { "group": "GOLD",     "price": "3.80" }
      ],
      "categories": [
        { "id": 1, "name": "Papel", "parent_id": null, "path": "1" },
        { "id": 3, "name": "Resmas", "parent_id": 1, "path": "1/3" }
      ]
    }
  ],
  "links": { ... },
  "meta": { "current_page": 1, "total": 6, ... }
}
```

**Response `200` — Cliente** (vê preço final do seu grupo; fallback para `base_price`):
```json
{
  "data": [
    {
      "id": 1,
      "sku": "RESMA-A4-500",
      "name": "Resma A4 500 Folhas",
      "price": "3.80",
      "qty": 200,
      "is_in_stock": true,
      "categories": [ ... ]
    }
  ]
}
```

---

#### `GET /products/{id}` 

Detalhe de um produto. Mesma lógica de preços por role.

**Response `404`:**
```json
{ "message": "No query results for model [App\\Models\\Product] 99" }
```

---

#### `POST /products` 

Criar produto. Invalida cache Redis (`products` tag).

**Request body:**
```json
{
  "sku": "ENV-C5",
  "name": "Envelope C5",
  "base_price": 4.50,
  "category_ids": [2, 5]
}
```

| Campo | Obrigatório | Regras |
|---|---|---|
| `sku` | ✅ | único |
| `name` | ✅ | — |
| `base_price` | ✅ | numérico ≥ 0 |
| `category_ids` | ❌ | array de IDs existentes |

**Response `201`:** recurso do produto criado (mesmo formato de GET).

**Response `422`** — SKU duplicado:
```json
{
  "message": "The sku has already been taken.",
  "errors": { "sku": ["The sku has already been taken."] }
}
```

---

#### `PATCH /products/{id}` 

Atualizar produto. Todos os campos são opcionais. Invalida cache Redis.

**Request body:**
```json
{
  "name": "Envelope C5 Premium",
  "base_price": 5.00,
  "category_ids": [2]
}
```

**Response `200`:** recurso do produto atualizado.

---

### Clientes

---

#### `GET /customers` 

Lista paginada de clientes.

**Response `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Customer One",
      "email": "customer1@ovol.com",
      "group": "STANDARD",
      "credit_limit": "5000.00",
      "payment_days": 30
    }
  ]
}
```

---

#### `GET /customers/{id}` 

Detalhe de um cliente.

---

#### `POST /customers` 

Criar cliente. A password é **gerada automaticamente** e retornada uma única vez na resposta.

**Request body:**
```json
{
  "name": "Gráfica Silva",
  "email": "silva@grafica.pt",
  "customer_group_id": 2,
  "credit_limit": 5000.00,
  "payment_days": 30
}
```

| Campo | Obrigatório | Regras |
|---|---|---|
| `name` | ✅ | — |
| `email` | ✅ | único, formato email |
| `customer_group_id` | ✅ | ID existente em `customer_groups` |
| `credit_limit` | ✅ | numérico ≥ 0 |
| `payment_days` | ✅ | inteiro ≥ 0 |

**Response `201`:**
```json
{
  "customer": {
    "id": 4,
    "name": "Gráfica Silva",
    "email": "silva@grafica.pt",
    "group": "GOLD",
    "credit_limit": "5000.00",
    "payment_days": 30
  },
  "generated_password": "aB3kX9mZqR1w"
}
```

---

#### `PATCH /customers/{id}` 

Atualizar dados comerciais de um cliente. Todos os campos são opcionais.

**Request body:**
```json
{
  "customer_group_id": 1,
  "credit_limit": 10000.00,
  "payment_days": 60
}
```

**Response `200`:** recurso do cliente atualizado.

---

### Encomendas

---

#### `GET /orders` 

Lista paginada. Admin vê todas; cliente vê apenas as suas.

**Response `200`:**
```json
{
  "data": [
    {
      "id": 1,
      "status": "submitted",
      "status_label": "Submetida",
      "total": "39.90",
      "notes": null,
      "customer": {
        "id": 1,
        "name": "Customer One",
        "email": "customer1@ovol.com",
        "group": "STANDARD"
      },
      "items": [
        {
          "product_id": 1,
          "sku": "RESMA-A4-500",
          "name": "Resma A4 500 Folhas",
          "quantity": 10,
          "price": "3.99",
          "total": "39.90"
        }
      ],
      "status_history": [
        { "status": "draft",     "status_label": "Rascunho",  "created_at": "2026-03-26T20:00:00Z" },
        { "status": "submitted", "status_label": "Submetida", "created_at": "2026-03-26T20:05:00Z" }
      ],
      "created_at": "2026-03-26T20:00:00Z"
    }
  ]
}
```

---

#### `GET /orders/{id}` 

Detalhe de uma encomenda. Cliente recebe `403` se tentar aceder a encomenda de outro cliente.

---

#### `POST /orders`  (cliente)

Criar encomenda em estado `draft`. O preço por item é resolvido pela tabela de preços do grupo do cliente (com fallback para `base_price`). Stock **não** é reservado nesta fase, porque é como se tratasse de um carinho e o cliente quando submete a encomenda é feita a validação de stock nesse momento.

**Request body:**
```json
{
  "items": [
    { "product_id": 1, "quantity": 10 },
    { "product_id": 3, "quantity": 5 }
  ],
  "notes": "Entrega urgente"
}
```

| Campo | Obrigatório | Regras |
|---|---|---|
| `items` | ✅ | array com pelo menos 1 item |
| `items.*.product_id` | ✅ | ID existente em `products` |
| `items.*.quantity` | ✅ | inteiro ≥ 1 |
| `notes` | ❌ | texto livre |

**Response `201`:** recurso da encomenda criada com status `draft`.

---

#### `POST /orders/{id}/submit`  (cliente)

Submete a encomenda. Verifica e desconta stock de cada produto dentro de uma transação com `SELECT FOR UPDATE` para evitar race conditions.

**Response `200`:** encomenda com status `submitted`.

**Response `422`** — stock insuficiente:
```json
{ "message": "Insufficient stock for product RESMA-A4-500. Available: 3." }
```

**Response `422`** — encomenda não está em `draft`:
```json
{ "message": "Only draft orders can be submitted." }
```

---

#### `PATCH /orders/{id}/status` 

Atualizar estado da encomenda. Ao cancelar, o stock é restaurado nos produtos. Emite evento Socket.io em tempo real para todos os clientes conectados.

**Request body:**
```json
{ "status": "approved" }
```

Valores aceites: `approved`, `preparing`, `shipped`, `cancelled`

**Fluxo de transições válidas:**

```
draft ──► submitted ──► approved ──► preparing ──► shipped
                │            │            │
                ▼            ▼            ▼
            cancelled    cancelled    cancelled
```

**Response `200`:** encomenda atualizada.

**Response `422`** — transição inválida:
```json
{ "message": "Cannot transition from 'draft' to 'approved'." }
```

**Evento Socket.io emitido** (canal `order.status.updated`):
```json
{
  "order_id": 1,
  "status": "approved",
  "status_label": "Aprovada",
  "customer_id": 1
}
```

---

## Eventos em Tempo Real

O servidor Node.js (`socket-server/server.js`) subscreve o canal Redis `order.status.updated` e faz broadcast via Socket.io para todos os clientes conectados.

O frontend demo ouve este evento e atualiza o badge da encomenda na tabela sem recarregar a página.

> **Nota:** `REDIS_PREFIX=` deve estar **vazio** no `.env` para que o canal pub/sub não seja prefixado e o servidor Node.js consiga subscrever corretamente.

---

## Notas de Implementação

- **Cache com tags** — `Cache::tags('products')` permite invalidar apenas os produtos sem limpar toda a cache Redis. A cache é reconstruída na próxima listagem.
- **Stock** — coluna `qty` + `is_in_stock` (boolean) nos produtos para leitura rápida de disponibilidade sem verificar se a quantidade é maior que zero.
- **Race conditions** — `SELECT FOR UPDATE` em transação no momento do submit impede sobrevenda em cenários concorrentes.
- **Estados em português** — tabela `order_statuses` com `status` (código) e `label` (nome PT), referenciada por FK em `orders` e `order_status_history`.
- **Password automática** — `POST /customers` gera password aleatória de 12 caracteres, retornada uma única vez na resposta `201`.
- **ForceJsonResponse** — middleware que força `Accept: application/json` em todas as rotas da API, garantindo respostas JSON mesmo em erros de validação.