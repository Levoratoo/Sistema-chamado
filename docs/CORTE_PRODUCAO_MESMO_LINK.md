# Corte para producao mantendo o mesmo link

Este guia foi feito para colocar o sistema em producao sem trocar a URL usada
pelos colaboradores.

## 1. Resposta curta

Sim, e possivel manter o mesmo link.

Voce so precisa mover o backend para um servidor de producao e apontar o DNS
(ou o reverse proxy) para o novo host.

## 2. Arquitetura minima para 2.000 usuarios

- 1 servidor web/app com PHP-FPM + Nginx (ou IIS equivalente).
- 1 banco MySQL dedicado com backup automatico.
- 1 processo dedicado para fila (`queue:work`).
- HTTPS ativo com certificado valido.

Observacao: 2.000 usuarios nao significa 2.000 simultaneos, mas essa base ja
exige sair de `localhost` e rodar com banco persistente e monitoramento.

## 3. Configuracao obrigatoria de ambiente

Use `env.production.example` como base e ajuste:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://SEU_LINK_FINAL`
- `QUEUE_CONNECTION=database` (ou `redis`)
- `SESSION_DRIVER=database` (ou `redis`)
- `CACHE_STORE=database` (ou `redis`)

Migrations novas adicionadas para suportar isso:

- `sessions`
- `failed_jobs`

## 4. Varredura antes do go-live

Na raiz do projeto:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/check-production-readiness.ps1
```

Corrija tudo que aparecer como `FAIL` antes do corte.

## 5. Deploy de producao

Na raiz do projeto:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/deploy-production.ps1
```

O script executa:

1. `php artisan down --retry=60`
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci` + `npm run build`
4. `php artisan migrate --force`
5. `php artisan config:cache route:cache view:cache event:cache`
6. `php artisan up`

## 6. Subir worker de fila

Em processo separado:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/start-queue-worker.ps1
```

Sem worker, emails/notificacoes podem ficar lentos e requests podem ficar
bloqueando sob carga.

## 7. Como manter o mesmo link na virada

1. Reduza TTL do DNS para 60s alguns dias antes.
2. Suba novo ambiente de producao em paralelo.
3. Rode checklist + deploy no novo ambiente.
4. Troque o apontamento DNS (ou backend do reverse proxy) para o novo servidor.
5. Valide login, abertura de chamado, anexos, fila e dashboard.
6. Monitore erros e latencia nas primeiras horas.

## 8. Rollback rapido

1. Reaponte DNS/proxy para o ambiente antigo.
2. Rode `php artisan up` no ambiente anterior (se necessario).
3. Investigue erro no novo ambiente sem pressao de producao.

## 9. Nao recomendado

- Rodar em `php artisan serve` para producao.
- Manter `APP_DEBUG=true`.
- Usar `QUEUE_CONNECTION=sync` em carga real.
- Depender de banco em maquina pessoal sem backup.
