# Little Stars Academy — School Management (Laravel + Tailwind + MySQL)

## Run
1. Laragon: start MySQL. `.env` already points to DB `school_management` (root, no password).
2. `php artisan migrate:fresh --seed`   (demo data)
3. `npm run build`  (or `npm run dev`)
4. `php artisan serve` → http://localhost:8000

## Demo logins (password: `password`)
admin@school.test · accounts@school.test · teacher@school.test · guardian@school.test · student@school.test
(phone login also works, e.g. 01900000001)

## Notes
- Bangla/English toggle everywhere (`lang/bn.json`, bilingual DB fields `*_bn`).
- Mobile = app-like bottom navbar + "More" sheet; desktop = sidebar. Installable (PWA manifest + service worker).
- Uploads go to `public/uploads`.
- `php artisan test` smoke-tests every page for every role in both languages (uses the seeded DB, rolls back).
- Original design kept in `_app/reference-home.html`? -> see `reference-home.html` in project root.
