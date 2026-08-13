# Features Skipped (with reasons)

| Feature | Reason |
|---|---|
| OpenAPI / Scribe API docs | Deliberately out of scope for this submission. The API surface is documented instead via the endpoint reference (`docs/endpoints/`) and a **Postman collection** (`docs/postman/`) that reviewers can import. |
| Frontend / SPA | The task is an API-only assignment; no frontend was requested. |
| Microservices architecture | A single, well-structured Laravel app is the appropriate shape for this task; splitting into services would be gold-plating. |
| Third-party tenancy package (e.g. stancl/tenancy) | Custom multi-tenancy was required by the task's instructions ("build our own"). |
| Third-party permission package (e.g. spatie/laravel-permission) | Custom RBAC was required by the task's instructions. |
| Custom rate limiting | Laravel's built-in `throttle:api` defaults are kept — no requirement to change them. |
| Native MySQL ENUM column for roles | String column + PHP enum cast chosen deliberately — adding roles later needs no migration and stays portable across databases. |
| Queued (async) audit writes | Synchronous observer writes keep the audit consistent with the expense transaction and preserve the acting user's identity; async adds infrastructure with no benefit at this scale. |

> Note: earlier working-draft omissions (user deletion, audit-log listing, logout, expense restore, API versioning) were all **implemented** before submission — the list above is the final state.
