# CodeIgniter 4 REST API Template

Template backend **CodeIgniter 4** chuẩn production trên **PHP 8.3+ / 8.4**, tích hợp sẵn **OpenAPI 3.1 (Swagger UI self-hosted)**, validation theo DTO, bộ lọc bảo mật, rate limiting, logging có cấu trúc (`X-Request-ID`) và quy trình kiểm soát chất lượng tự động (PHPStan, PHP-CS-Fixer, Prettier, Husky, Commitlint).

## Tech Stack

| Thành phần           | Công nghệ / Gói                             | Phiên bản cài đặt       |
| -------------------- | ------------------------------------------- | ----------------------- |
| Runtime              | PHP (Strict Types)                          | 8.3+ (tested on 8.4.28) |
| Framework            | `codeigniter4/framework`                    | v4.7.6                  |
| OpenAPI Generator    | `zircote/swagger-php`                       | 7.11.0 (OpenAPI 3.1.0)  |
| Swagger UI Assets    | `swagger-ui-dist`                           | 5.36.0 (self-hosted)    |
| Static Analysis      | `phpstan/phpstan`                           | 2.3.7 (Level 8)         |
| Code Formatter (PHP) | `friendsofphp/php-cs-fixer`                 | v3.95.32 (`@PER-CS2.0`) |
| Unit Testing         | `phpunit/phpunit`                           | 10.5.67                 |
| JS/JSON/MD Formatter | `prettier`                                  | 3.10.1                  |
| Git Hooks & Commits  | `husky` / `lint-staged` / `@commitlint/cli` | 9.1.7 / 17.6.3 / 21.3.0 |

## Yêu cầu hệ thống

- **PHP** >= 8.2 (khuyến nghị **8.3** hoặc **8.4**, xem `.php-version`) với extension `intl`, `mbstring`, `json`.
- **Composer** >= 2.x.
- **Node.js** >= 22 (xem `.nvmrc`) & **npm**.
- **Git** (để kích hoạt Husky pre-commit và commit-msg hooks).

## Quick Start

```bash
# 1. Cài đặt dependencies PHP & Node (tự động đồng bộ Swagger UI assets)
composer install
npm install

# 2. Tạo file cấu hình môi trường (giữ nguyên PORT=3000)
cp .env.example .env

# 3. Khởi chạy server development
npm run dev
```

- API Base URL: `http://localhost:3000/api`
- Health Check: `http://localhost:3000/api/health`
- Swagger UI (self-hosted): `http://localhost:3000/docs`
- OpenAPI 3.1 JSON Spec: `http://localhost:3000/docs-json`

## Biến môi trường (`.env`)

`EnvValidator` tự động kiểm tra các biến môi trường ngay khi khởi động (`pre_system`) và fail-fast nếu thiếu hoặc sai định dạng.

| Biến                | Mặc định                  | Mô tả                                                             |
| ------------------- | ------------------------- | ----------------------------------------------------------------- |
| `CI_ENVIRONMENT`    | `development`             | Môi trường chạy (`development`, `testing`, `production`)          |
| `PORT`              | `3000`                    | Cổng HTTP server (1–65535; mặc định giữ `3000`)                   |
| `APP_URL`           | `http://localhost:3000`   | URL gốc hợp lệ của ứng dụng                                       |
| `API_PREFIX`        | `/api`                    | Tiền tố route cho toàn bộ REST API                                |
| `SWAGGER_PATH`      | `/docs`                   | Đường dẫn Swagger UI (`/docs-json` cho spec JSON)                 |
| `CORS_ORIGIN`       | `*`                       | Origin được phép truy cập (`*` hoặc danh sách phân cách dấu phẩy) |
| `app.baseURL`       | `'http://localhost:3000'` | Base URL nội bộ của CodeIgniter 4                                 |
| `RATE_LIMIT_MAX`    | `60`                      | Số request tối đa trong một cửa sổ thời gian                      |
| `RATE_LIMIT_WINDOW` | `60`                      | Độ dài cửa sổ rate limit (giây)                                   |

## Cấu trúc thư mục & Quy tắc phân lớp

```text
codeigniter_template/
├── app/
│   ├── Common/                 # Thành phần dùng chung toàn hệ thống
│   │   ├── Config/             # EnvValidator (fail-fast boot)
│   │   ├── Exceptions/         # AppException, ValidationException, NotFoundException, ApiExceptionHandler
│   │   ├── Http/               # ApiResponse ({ success, data, message, timestamp })
│   │   ├── Swagger/            # OpenApiSpec & SwaggerController (/docs, /docs-json)
│   │   └── Validation/         # DtoValidator bọc Services::validation()
│   ├── Config/                 # Routes, Filters, Services DI, Events, Exceptions
│   ├── Controllers/            # BaseController (ResponseTrait + incomingRequest helper)
│   ├── Features/
│   │   └── Example/            # Feature module mẫu (CRUD persists tại writable/data/examples.json)
│   │       ├── Controllers/    # HealthController, ExampleController (thin controllers)
│   │       ├── Dto/            # CreateExampleDto, UpdateExampleDto, ExampleResponseDto (final readonly)
│   │       ├── Models/         # ExampleModel (final readonly entity)
│   │       └── Services/       # ExampleService (business logic + flock JSON store)
│   └── Filters/                # CorsFilter, SecurityHeadersFilter, RateLimitFilter, RequestIdFilter
├── public/                     # Web root & public/swagger-ui/ (generated)
├── scripts/                    # Helper Node scripts cross-platform (php-run, serve, build)
├── tests/                      # PHPUnit unit/feature tests
└── writable/                   # Cache, logs, session, data (examples.json)
```

### Quy tắc kiến trúc

- **Thin Controllers**: Chỉ trích xuất JSON, gọi `DtoValidator`, chuyển giao cho Service và trả về `ApiResponse`.
- **Immutable DTOs & Models**: Sử dụng `final readonly class` cùng `declare(strict_types=1);` trên 100% file PHP.
- **Unified Response Envelope**: Mọi phản hồi (thành công hoặc lỗi) đều theo dạng `{ success, data, message, timestamp }`.
- **Mandatory OpenAPI 3.1**: Mọi endpoint mới phải có `OpenApi\Attributes` để hiển thị trên `/docs`.

## Danh sách npm scripts

| Lệnh                 | Mô tả                                                                                   |
| -------------------- | --------------------------------------------------------------------------------------- |
| `npm run dev`        | Khởi chạy server phát triển theo `PORT` trong `.env` (`3000`)                           |
| `npm run build`      | Đồng bộ `swagger-ui-dist` vào `public/swagger-ui/`, xóa cache và kiểm tra routes/config |
| `npm start`          | Chạy server từ cấu hình hiện tại                                                        |
| `npm run type-check` | Chạy PHPStan (Level 8) kiểm tra kiểu tĩnh                                               |
| `npm run lint`       | Kiểm tra PHP-CS-Fixer (`--dry-run`) và Prettier                                         |
| `npm run format`     | Tự động format toàn bộ PHP, JS/MJS, JSON và Markdown                                    |
| `npm test`           | Chạy bộ test PHPUnit                                                                    |

## Conventional Commits

Dự án sử dụng **Husky** + **Commitlint** (`@commitlint/config-conventional`):

- `feat: add user authentication endpoint`
- `fix: handle empty patch payload in ExampleController`
- `chore: update swagger-ui-dist assets`
- `docs: update API environment table`
- `refactor: extract shared php environment resolver`
- `test: add unit tests for ExampleService`
