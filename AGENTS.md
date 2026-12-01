# CodeIgniter 4 API Template — Agent & Architecture Rules

## Tech & PHP Standards

- Target **PHP 8.3+/8.4** and **CodeIgniter 4.7+**; every created or edited PHP file in `app/`, `public/index.php`, `tests/`, and tooling configs MUST declare `declare(strict_types=1);`.
- Use modern CI4 conventions (`$routes->group()`, `BaseController` + `ResponseTrait`, `Services::*` DI container, typed properties, `final readonly class` DTOs/Models).
- **Banned Legacy CI3 Syntax**: NEVER use `$this->load->model()`, `$this->input->post()`, `$this->input->get()`, `CI_Controller`, `CI_Model`, or un-namespaced procedural controllers.

## Layered Feature Architecture

- `app/Features/<Feature>/Controllers/`: Thin HTTP controllers extending `BaseController`. Parse JSON via `DtoValidator`, validate into `final readonly class` DTOs, delegate logic to injected Services, and return `ApiResponse::success()` / `ApiResponse::created()`.
- `app/Features/<Feature>/Dto/`: `final readonly class` request/response DTOs with CI4 `rules()` and `#[OA\Schema]` attributes.
- `app/Features/<Feature>/Services/`: Business logic and persistence, registered in `app/Config/Services.php` and constructor-injected into controllers.
- `app/Features/<Feature>/Models/`: `final readonly class` immutable domain entities.
- `app/Common/`: Shared infrastructure (`EnvValidator`, `ApiResponse`, `DtoValidator`, `ApiExceptionHandler`, `AppException`, `NotFoundException`, `ValidationException`, `SwaggerController`).

## Mandatory OpenAPI 3.1 Documentation

- Every new or modified endpoint MUST include `OpenApi\Attributes` (`#[OA\Get]`, `#[OA\Post]`, `#[OA\Patch]`, `#[OA\Delete]`, `#[OA\Parameter]`, `#[OA\RequestBody]`, `#[OA\Response]`) and reference DTO schemas.
- Self-hosted Swagger UI is served at `/docs` (`SWAGGER_PATH`) and OpenAPI 3.1 JSON spec at `/docs-json` from `public/swagger-ui/`; NEVER add external CDN URLs.

## Security, Filters & Quality Gates

- Keep `CorsFilter`, `SecurityHeadersFilter`, `RateLimitFilter` (`Services::throttler()`), and `RequestIdFilter` active on API routes; all errors must flow through `ApiExceptionHandler` as `{ success: false, data: null, message, timestamp }`.
- Keep `PORT=3000` in `.env` and `.env.example`; validate all required variables in `EnvValidator::validate()` on `pre_system` boot.
- Before finishing any task, verify `npm run type-check` (PHPStan Level 8), `npm run lint` (PHP-CS-Fixer + Prettier), `npm run build`, and `npm test` all pass with zero errors.
