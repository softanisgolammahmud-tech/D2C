# Admin Merchant Frontend

This app is structured using a standard feature-based React architecture under `frontend/admin-merchant`.

## Folder structure

```txt
src/
  app/                  # app entry composition and routes
  features/
    auth/               # auth context + login page
    catalog/            # catalog pages (products/categories)
  shared/
    layouts/            # reusable app layouts
    lib/                # shared utilities and API client
    types/              # shared TypeScript types
  assets/               # static frontend assets
  main.tsx              # React bootstrap entrypoint
```

## Scripts

- `npm run dev` - start local development server
- `npm run build` - type-check and build production bundle
- `npm run lint` - run oxlint checks
- `npm run preview` - preview production build locally

## Standards

- Keep business logic inside feature folders (`src/features/*`).
- Keep reusable framework-agnostic code inside `src/shared/*`.
- Add new pages to the relevant feature and wire them in `src/app/App.tsx`.
