# Message Batch Sender (Laravel 10/11 • Redis + MySQL)

Belirli bir segmentteki kullanıcılara **toplu mesaj** gönderen, gönderimleri **kuyruk** ile yöneten ve **Redis**’e (bonus) cacheleyen örnek proje.

- **Her 5 saniyede en fazla 2 mesaj** kuralı (Redis throttle)  
- **Repository + Service** katmanları  
- **Queue / Job / Worker** mimarisi  
- **Artisan Command:** `messages:dispatch`  
- **API Endpoints:** gönderilen mesajların ID listesini döner  
- **OpenAPI** dosyası  
- **Seeder + Testler**  

---

## Mimari
```
app/
 ├─ Console/Commands/MessagesDispatchCommand.php   # Pending kayıtları kuyruğa atar (0,0,5,5,...)
 ├─ Jobs/SendMessageJob.php                        # Mesajı gönderir; Redis throttle (2/5s)
 ├─ Services/
 │   ├─ MessageService.php                         # İş kuralı; DB işaretleme + Redis cache
 │   ├─ MessageGatewayInterface.php
 │   └─ WebhookMessageGateway.php                  # HTTP webhook ile sağlayıcıya gönderim
 ├─ Providers/MessageServiceProvider.php           # IoC bağlamaları
 └─ Repositories/
     ├─ MessageDeliveryRepositoryInterface.php
     └─ EloquentMessageDeliveryRepository.php
database/
 ├─ migrations/                                    # message_deliveries tablosu vs.
 └─ seeders/MessageDeliverySeeder.php              # Örnek veriler
routes/
 └─ api.php / web.php                              # API ve opsiyonel mock provider
```

**Veritabanı (message_deliveries)**  
`id, recipient_phone, content, status(pending/sent/failed), provider_message_id, sent_at, error_message, timestamps`

**Redis anahtarları (namespace varsayılan: `messages`)**
- `messages:sent:{dbId}` → `hash{ message_id, sent_at }` (+ TTL isteğe bağlı)
- `messages:sent:ids` → `list` (son ID’ler)
- `messages:sent:index` → `zset` (sent timestamp sıralı)
- Throttle anahtarı: `messages:send` (Redis throttle)

---

## Gereksinimler
- PHP 8.1+ (öneri 8.2/8.3)
- Composer
- Node/NPM (sadece UI derlemesi gerekiyorsa)
- Docker & Docker Compose (Redis+MySQL için)
- Redis için **phpredis**.

---

## Kurulum (Önerilen: Laravel host’ta, Redis+MySQL Docker’da)

### 1) Docker’da Redis + MySQL
Proje köküne `docker-compose.yml` ekleyin:
```yaml
version: "3.9"
services:
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: insider
    ports:
      - "3307:3306"
    volumes:
      - mysql_data:/var/lib/mysql
    command: ["--default-authentication-plugin=mysql_native_password"]

  redis:
    image: redis:7-alpine
    ports:
      - "6379:6379"
    volumes:
      - redis_data:/data
    command: ["redis-server", "--appendonly", "yes"]

volumes:
  mysql_data:
  redis_data:
```
> Daha önce farklı `MYSQL_DATABASE` ile init ettiyseniz: `docker compose down -v` ile temiz başlangıç yapın.

```bash
docker compose up -d
docker compose exec mysql mysql -uroot -proot -e "SHOW DATABASES;"  # 'insider' görünmeli
```

### 2) Proje bağımlılıkları
```bash
composer install
php artisan key:generate
```

### 3) `.env`
```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=insider
DB_USERNAME=root
DB_PASSWORD=root

# Laravel 11'de CACHE_STORE kullanılır (10'da CACHE_DRIVER)
CACHE_STORE=redis
QUEUE_CONNECTION=redis

# Redis client: Windows'ta predis pratik
REDIS_CLIENT=predis
# (phpredis kullanıyorsanız: REDIS_CLIENT=phpredis ve DLL kurulu olmalı)
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null

# Mesaj ayarları
MESSAGE_PROVIDER_WEBHOOK=https://webhook.site/<senin-uuid>
MESSAGE_CHAR_LIMIT=160
MESSAGE_REDIS_NAMESPACE=messages
MESSAGE_REDIS_TTL=604800
MESSAGE_PREFER_REDIS_READS=true
```
> `.env`’de **aynı satırda** `#` ile yorum bırakmayın (özellikle `DB_PORT`!).

### 4) Migrasyon & Seeder
```bash
php artisan migrate --force
php artisan db:seed --class=MessageDeliverySeeder --no-interaction
```

---

## Çalıştırma

### Uygulama (lokal)
```bash
php artisan serve
```

### Kuyruk worker
```bash
php artisan queue:work --queue=messages --sleep=1 --tries=3
```

### Dispatcher (pending mesajları sıraya atar)
```bash
php artisan messages:dispatch
# veya sadece planı görmek için:
php artisan messages:dispatch --dry-run
```

**Not:**  
- İlk iki iş **t=0** anında çalışır, sonra **t=5s** iki iş, **t=10s** iki iş… (0,0,5,5,10,10, …)  
- Job içinde Redis **throttle** vardır → kaç worker olursa olsun **5 sn’de en fazla 2 gönderim** garanti.


## API

### 1) Gönderilmiş mesajların provider ID’leri (sayfalı, DB)
```
GET /api/messages/sent/ids?per_page=50
```
Örnek yanıt:
```json
{
  "data": ["m-uuid1","m-uuid2", "..."],
  "count": 123,
  "current_page": 1,
  "per_page": 50
}
```

### 2) Gönderilmiş mesajların tam kayıtları (sayfalı, DB)
```
GET /api/messages/sent?per_page=50
```
(Laravel paginator yapısı)

### 3) En son gönderilen provider ID’leri (Redis-first, DB fallback)
```
GET /api/messages/sent/ids/recent?limit=50
```
Yanıt:
```json
{ "data": ["m-uuidX", "..."], "count": 50 }
```

---

## OpenAPI/Swagger
Proje kökündeki `openapi.yaml` ile:
```yaml
openapi: 3.0.3
info: { title: Message Batch API (DB + Redis), version: 1.0.0 }
servers: [{ url: http://127.0.0.1:8000 }]


## Testler

### `.env.testing` (MySQL ile test)
Proje köküne `.env.testing`:
```
APP_ENV=testing
APP_KEY=base64:...  # php artisan key:generate --show ile üret

CACHE_STORE=array
QUEUE_CONNECTION=sync

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=insider_test
DB_USERNAME=root
DB_PASSWORD=root
```
Test DB:
```bash
docker compose exec mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS insider_test;"
```

`phpunit.xml` içindeki **SQLite** satırlarını kaldırın/yoruma alın. Örnek `<php>` bloğu:
```xml
<php>
  <server name="APP_ENV" value="testing"/>
  <server name="APP_KEY" value="base64:..."/>
  <server name="CACHE_STORE" value="array"/>
  <server name="QUEUE_CONNECTION" value="sync"/>

  <server name="DB_CONNECTION" value="mysql"/>
  <server name="DB_HOST" value="127.0.0.1"/>
  <server name="DB_PORT" value="3307"/>
  <server name="DB_DATABASE" value="insider_test"/>
  <server name="DB_USERNAME" value="root"/>
  <server name="DB_PASSWORD" value="root"/>
</php>
```

Çalıştırma:
```bash
php artisan test
# veya belirli dosya:
php artisan test --filter=MessageServiceTest
```

---

## Doğrulama & Gözlem


**Laravel Tinker:**
```bash
php artisan tinker
>>> config('queue.default');                      // "redis"
>>> \Illuminate\Support\Facades\Redis::ping();    //  true (phpredis)
>>> \App\Models\MessageDelivery::where('status','sent')->count();
```

---


## Teknik Notlar

- **Dispatcher:** `messages:dispatch` → pending kayıtları `0,0,5,5,10,10,...` gecikmelerle `messages` kuyruğuna atar.  
- **Job:** `SendMessageJob` → `Redis::throttle('messages:send')->allow(2)->every(5)` ile global hız limiti.  
- **Service:** `MessageService::send()` → içerik uzunluğu kontrolü, gateway çağrısı, DB `sent/failed` işaretleme, Redis’e yazma (hata olsa bile gönderim başarısını bozmamanız önerilir).  
