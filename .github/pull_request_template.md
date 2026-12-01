## Summary

- Describe what changed and why.

## Checklist

- [ ] `declare(strict_types=1);` added to all new/edited PHP files
- [ ] DTOs use `final readonly class` with validation rules and `#[OA\Schema]`
- [ ] New/modified endpoints include OpenAPI 3.1 (`OpenApi\Attributes`) annotations and verify cleanly on `/docs`
- [ ] `npm run type-check` (PHPStan) passes with 0 errors
- [ ] `npm run lint` (PHP-CS-Fixer + Prettier) passes
- [ ] `npm run build` and `npm test` pass
- [ ] `.env.example` updated if any environment variable changed (keep `PORT=3000`)
