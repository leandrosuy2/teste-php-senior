# API de Catálogo – Como rodar tudo

API REST Laravel 10 (produtos, busca ElasticSearch, cache Redis). Abaixo está **tudo** que você precisa fazer para subir e rodar o projeto.

---

## O que você precisa ter instalado

- **Docker** e **Docker Compose** (recomendado para rodar a API completa)
- **Git** (para clonar o repositório)

Opcional (só se for rodar **sem** Docker na sua máquina):

- PHP 8.2+
- Composer 2.x
- MySQL 8, Redis e Elasticsearch 8 (ou usar só Docker mesmo)

---

## Rodar TUDO com Docker (recomendado)

Siga os passos **nessa ordem**.

### Passo 1: Abrir o terminal na pasta do projeto

```bash
cd C:\caminho\para\php-senior-challenge
```

(Use o caminho real da pasta do projeto no seu PC.)

---

### Passo 2: Subir os containers

Isso sobe: **app** (PHP), **nginx** (porta 8080), **MySQL**, **Redis**, **Elasticsearch** e **queue** (fila de jobs).

```bash
docker compose up -d
```

Espere uns 30–60 segundos na primeira vez (MySQL e Elasticsearch levam um pouco para ficar “healthy”).

Para ver se está tudo rodando:

```bash
docker compose ps
```

Todos os serviços devem estar “Up” ou “running”.

---

### Passo 3: Copiar o arquivo de ambiente

```bash
docker compose exec app cp .env.example .env
```

Isso cria o `.env` com as configs certas para Docker (MySQL, Redis, Elasticsearch, etc.).

---

### Passo 4: Instalar as dependências do PHP (Composer)

```bash
docker compose exec app composer install
```

Isso instala o Laravel e todas as libs (Elasticsearch, etc.). **Obrigatório antes de rodar qualquer comando `artisan`.**

---

### Passo 5: Gerar a chave da aplicação

```bash
docker compose exec app php artisan key:generate
```

Sem isso a API não inicia direito.

---

### Passo 6: Rodar as migrations (criar tabelas no MySQL)

```bash
docker compose exec app php artisan migrate
```

Confirme com “yes” se perguntar. As tabelas (incluindo `products`) serão criadas no banco `catalog`.

---

### Passo 7: (Opcional) Popular o banco com dados de exemplo

```bash
docker compose exec app php artisan db:seed
```

Isso insere alguns produtos de exemplo. Pode pular se quiser começar com o banco vazio.

---

### Passo 8: (Opcional) Link do storage para imagens

Se for usar o upload de imagem (`POST /api/products/{id}/image`), crie o link simbólico para servir arquivos:

```bash
docker compose exec app php artisan storage:link
```

---

### Passo 9: Acessar a API

- **URL base:** `http://localhost:8080`
- **Exemplo:** listar produtos → `http://localhost:8080/api/products`

No navegador ou no Postman/Insomnia:

- `GET http://localhost:8080/api/products` → lista de produtos (pode vir vazia se não rodou o seed).

Pronto. A API está no ar.

**Documentação interativa (Swagger/OpenAPI):** [http://localhost:8080/api/documentation](http://localhost:8080/api/documentation) — endpoints, parâmetros, schemas e “Try it out”.

**Desenvolvimento:** alterações em código PHP são aplicadas na hora (sem reiniciar). O worker da fila reinicia a cada 1 minuto para pegar mudanças em jobs/observers.

---

## Resumo dos comandos (copiar e colar)

Se você já está na pasta do projeto e quer fazer tudo de uma vez (depois do `docker compose up -d`):

```bash
docker compose exec app cp .env.example .env
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
docker compose exec app php artisan storage:link
```

Depois acesse: **http://localhost:8080/api/products** (ou **http://localhost:8080/api/health** para verificar os serviços).  
**Documentação Swagger:** **http://localhost:8080/api/documentation**

---

## Documentação da API (Swagger / OpenAPI)

A API possui documentação OpenAPI 3 em **Swagger UI**, com todos os endpoints, parâmetros, body de exemplo e “Try it out”:

- **URL (Docker):** [http://localhost:8080/api/documentation](http://localhost:8080/api/documentation)
- **URL (artisan serve):** [http://localhost:8000/api/documentation](http://localhost:8000/api/documentation)

A spec está em `public/docs/openapi.yaml` e pode ser importada em Postman/Insomnia se desejar.

---

## Como rodar os testes

### Dentro do Docker (recomendado)

```bash
docker compose exec app php artisan test
```

Os testes usam SQLite em memória (configurado no `phpunit.xml`). Não precisa de MySQL para os testes.

### Lint (formatação de código)

```bash
docker compose exec app ./vendor/bin/pint --test
```

Para corrigir o estilo automaticamente:

```bash
docker compose exec app ./vendor/bin/pint
```

---

## Rodar sem Docker (só na sua máquina)

Só faça isso se tiver **PHP 8.2**, **Composer**, **MySQL**, **Redis** e **Elasticsearch** instalados e rodando.

1. Instalar dependências:
   ```bash
   composer install
   ```

2. Copiar e configurar ambiente:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Edite o `.env` e coloque:
   - `DB_HOST=127.0.0.1`, `DB_DATABASE=catalog`, `DB_USERNAME=root`, `DB_PASSWORD=sua_senha`
   - `REDIS_HOST=127.0.0.1`
   - `ELASTICSEARCH_HOST=127.0.0.1:9200`

3. Criar o banco no MySQL (exemplo):
   ```sql
   CREATE DATABASE catalog;
   ```

4. Rodar migrations e seed:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

5. Subir a API:
   ```bash
   php artisan serve
   ```
   A API fica em `http://localhost:8000`. Use essa porta nos exemplos abaixo em vez de 8080.

6. (Opcional) Worker da fila (para sincronizar com ElasticSearch ao criar/editar produtos):
   ```bash
   php artisan queue:work
   ```
   Deixe esse comando rodando em outro terminal.

---

## Testar os endpoints

### Pelo navegador

- Listar produtos:  
  http://localhost:8080/api/products

### Pelo arquivo `api-catalog.http`

No VS Code, instale a extensão **REST Client**. Abra o arquivo `api-catalog.http` na raiz do projeto e use os links “Send Request” que aparecem em cima de cada bloco.

Se a API estiver em outra porta (ex.: 8000), edite no topo do arquivo:

```http
@baseUrl = http://localhost:8000/api
```

### Exemplos com curl (PowerShell / CMD)

Listar produtos:

```bash
curl http://localhost:8080/api/products
```

Criar um produto:

```bash
curl -X POST http://localhost:8080/api/products -H "Content-Type: application/json" -d "{\"sku\":\"SKU-999\",\"name\":\"Produto Teste\",\"description\":\"Desc\",\"price\":99.90,\"category\":\"Teste\"}"
```

Buscar produtos (ElasticSearch):

```bash
curl "http://localhost:8080/api/search/products?q=notebook"
```

---

## Endpoints disponíveis

| Método | URL | O que faz |
|--------|-----|-----------|
| GET | /api/products | Lista produtos (paginado; filtros: category, status, min_price, max_price) |
| POST | /api/products | Cria produto (body JSON: sku, name, description, price, category, status) |
| GET | /api/products/{id} | Busca um produto por ID |
| PUT | /api/products/{id} | Atualiza produto |
| DELETE | /api/products/{id} | Remove produto (soft delete) |
| POST | /api/products/{id}/image | Upload de imagem (form-data, campo `image`) |
| GET | /api/search/products | Busca (parâmetros: q, category, min_price, max_price, status, sort, order, page, per_page) |
| GET | /api/health | Health check (MySQL, Redis, ElasticSearch) |
| GET | /api/documentation | Documentação interativa da API (Swagger UI) |

Base URL: **http://localhost:8080** (ou 8000 se rodou com `php artisan serve`).

---

## Se der erro

### “Connection refused” ou “could not find driver”

- Certifique-se de que rodou **todos** os passos (principalmente `composer install`, `migrate`, `key:generate`).
- Com Docker: confira se os containers estão up: `docker compose ps`. Se MySQL ou Elasticsearch estiverem reiniciando, espere 1–2 minutos e tente de novo.

### "Permission denied" em storage/logs/laravel.log

- O entrypoint do container já ajusta permissões ao subir. Reconstrua e suba de novo:
  ```bash
  docker compose down
  docker compose up -d --build
  ```
- Se ainda falhar, rode manualmente dentro do container:
  ```bash
  docker compose exec app chmod -R 775 storage bootstrap/cache
  ```

### "Table 'catalog.products' doesn't exist"

- Rode as migrations:
  ```bash
  docker compose exec app php artisan migrate
  ```

### Migrations falham (MySQL)

- Com Docker: o MySQL pode ainda não estar pronto. Espere 30–60 s e rode de novo:
  ```bash
  docker compose exec app php artisan migrate
  ```
- Sem Docker: confira no `.env` se `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` estão corretos e se o banco `catalog` existe.

### Porta 8080 já em uso

Edite o `docker-compose.yml` e mude a linha dos ports do nginx, por exemplo:

```yaml
ports:
  - "9080:80"
```

Aí a API fica em **http://localhost:9080**.

### Testes falhando (SQLite)

- Com Docker: use `docker compose exec app php artisan test`.
- Sem Docker: é preciso ter a extensão **pdo_sqlite** no PHP. No Windows (XAMPP etc.) pode ser que ela não venha ativa; nesse caso rode os testes dentro do Docker.

---

## Estrutura do projeto (resumo)

- **API:** Laravel 10, PHP 8.2.
- **Banco:** MySQL 8 (tabela `products`, soft delete).
- **Busca:** ElasticSearch 8 (índice `products`; sincronizado por Observer + Job na fila Redis).
- **Cache:** Redis (GET produto por ID e GET busca; TTL 60–120s; invalidação ao alterar/excluir produto).
- **Docker:** app (PHP-FPM), nginx (8080), mysql, redis, elasticsearch, queue (worker).

---

## Decisões técnicas

- **ID do produto:** autoincremento (simplicidade e compatibilidade com ElasticSearch/Redis).
- **Soft delete:** uso de `SoftDeletes` no model; exclusões não removem o registro fisicamente.
- **Sincronização ElasticSearch:** Observer + Job na fila Redis (assíncrona e resiliente).
- **Cache:** Redis com TTL configurável (60–120s); cache do GET por ID e da busca por parâmetros; sem cache para `page > 50` na busca; invalidação do cache de busca (Redis tags) ao alterar/excluir produto.
- **Testes:** SQLite em memória no PHPUnit para velocidade e isolamento; runtime em produção com MySQL.
- **Storage:** disco local por padrão; S3 quando `FILESYSTEM_DISK=s3` e credenciais AWS configuradas.
- **API:** Controllers → Services → Repositories; DTO (`ProductData`); Form Requests para validação; respostas JSON padronizadas.

---

## Limitações conhecidas

- **ElasticSearch:** em testes o serviço é mockado; testes de integração reais com ES exigiriam container no CI.
- **Upload de imagem:** em ambiente local usa `storage/app/public`; é necessário rodar `php artisan storage:link` (veja Passo 8 ou Resumo dos comandos) para as URLs das imagens funcionarem.

---

## Próximos passos

Melhorias opcionais para evoluir o projeto após o escopo atual:

- **Testes:** testes de integração com ElasticSearch real no CI (container de serviço), além dos mocks atuais.
- **Segurança:** rate limiting mais fino por rota e autenticação (API key ou Laravel Sanctum) para produção.
- **Observabilidade:** métricas (ex.: Prometheus); o endpoint `/api/health` já verifica MySQL, Redis e ElasticSearch.
- **Resiliência:** retry com backoff no job de sync com ElasticSearch e dead-letter para jobs que falharem repetidamente.

---

Se seguir o “Rodar TUDO com Docker” e o “Resumo dos comandos”, você consegue rodar tudo do zero. Qualquer passo que falhar, use a seção “Se der erro” ou confira se nenhum comando foi pulado.
