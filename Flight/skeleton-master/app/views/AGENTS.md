# AGENTS — PHP views

Read the root [AGENTS.md](../../AGENTS.md) first and the security rules in [SECURITY.md](../../SECURITY.md).

## Conventions

1. Application views live in `app/views/` as PHP templates (`.php`) and are rendered by Flight's native view engine.
2. Controllers call `$app->render('path/to/view.php', $data)`; the configured view root is `app/views/`.
3. Use PHP includes for shared layouts and partials. Keep data access and business logic in controllers/models.
4. Escape every dynamic value before writing it to HTML with `htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` or the Flight view escaping helper.
5. Never print request data, database content, or error messages without escaping. Keep the configured view-path restriction enabled.
6. Inline styles or scripts must use the per-request CSP nonce passed by the controller. Prefer local assets for larger styles/scripts.
7. Keep templates readable and avoid declaring global helper functions from a view; use small local closures or shared PHP partials.

## Do not

- Add templates in another syntax or introduce a second template engine.
- Put SQL, authorization decisions, or business rules in views.
- Use `eval`, `extract` on request data, or include a template path supplied by the client.
- Disable HTML escaping for user-provided or database values.
