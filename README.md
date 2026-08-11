# EuNaFeira — API (Laravel + Sanctum)

Backend da API que o app Flutter **EuNaFeira** consome. Roda inteiramente em
Docker: **PHP 8.3-FPM + Nginx + MariaDB 11 + Redis 7**.

O projeto Laravel fica versionado em `./src`. Na primeira subida, o container
instala as dependências, ajusta o `.env`, gera a `APP_KEY` e roda as migrations
automaticamente. Autenticação via **Sanctum**, com os endpoints que o app espera.

## Estrutura

```
EuNaFeira-Api/
├── docker-compose.yml        # app (php-fpm) + nginx + mariadb + redis
├── .env.example              # credenciais do banco (nível docker)
├── Makefile                  # atalhos: up, down, shell, artisan...
├── docker/
│   ├── php/
│   │   ├── Dockerfile        # PHP 8.3 + extensões + redis + composer
│   │   ├── entrypoint.sh     # bootstrap na 1ª execução (deps, .env, migrations)
│   │   └── local.ini
│   └── nginx/default.conf
└── src/                      # o projeto Laravel (versionado; vendor/ ignorado)
```

## Como subir

```bash
cp .env.example .env      # ajuste as senhas se quiser
docker compose up -d --build   # ou: make up
```

Na primeira vez o entrypoint leva alguns minutos (instala as dependências do
Composer). Acompanhe com:

```bash
docker compose logs -f app     # ou: make logs
```

Quando aparecer `Pronto. API em http://localhost:8000/api`, está no ar.

## Serviços

| Serviço | Host interno | Porta no host |
|---------|--------------|---------------|
| API (Nginx) | `nginx`  | `8000` |
| MariaDB     | `db`     | `3306` |
| Redis       | `redis`  | `6379` |

Redis já vem configurado como driver de **cache**, **fila** e **sessão**.

## Endpoints (esperados pelo app Flutter)

| Método | Rota            | Auth     | Retorno              |
|--------|-----------------|----------|----------------------|
| POST   | `/api/register` | pública  | `{ token, user }`    |
| POST   | `/api/login`    | pública  | `{ token, user }`    |
| GET    | `/api/user`     | Sanctum  | dados do usuário     |
| POST   | `/api/logout`   | Sanctum  | invalida o token     |

## Conectando o app Flutter

O app já aponta para esta API por padrão:

- Emulador Android → `http://10.0.2.2:8000/api`
- iOS Simulator / Web → `http://localhost:8000/api`

Para dispositivo físico, rode o app com o IP da máquina:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.0.10:8000/api
```

## Comandos úteis

```bash
make shell                    # bash no container
make artisan c="route:list"   # rodar artisan
make migrate                  # migrations
make test                     # testes
make down                     # parar tudo
```

## Notas

- O código-fonte mora em `src/` e é editado diretamente — as alterações são
  versionadas normalmente pelo Git.
- Para zerar o banco, derrube com o volume (`docker compose down -v`) e suba de
  novo; as migrations rodam automaticamente no boot.
