# 📜 AstroRestro Development Guidelines

As per the partner agreement, these rules are **MANDATORY** for all internal development:

## 1. UI Framework (DaisyUI 5 Only)
- **NO CUSTOM CSS:** Use DaisyUI utility classes or components for everything.
- **Buttons:** Always use `btn`, `btn-primary`, `btn-secondary`, etc.
- **Forms:** Use `input-bordered`, `select-bordered`, `checkbox-primary`.
- **Layouts:** Use `card`, `navbar`, `footer`, `drawer`, and `hero`.
- **Colors:** Use semantic colors (`primary`, `secondary`, `accent`, `base-100`, `base-200`, `info`, `success`, `warning`, `error`).

## 2. Multi-Branch Logic
- All models (except Global Catalog) MUST use the `BranchScoped` trait.
- All new tables MUST have a `branch_id` column indexed and foreign-keyed to `branches`.

## 3. Data Integrity
- **Price Snapshots:** Never trust the product price from the `products` table for old orders. Always save the price at the time of sale in `order_items`.
- **Soft Deletes:** Use `SoftDeletes` on all transactional and catalog data.

## 4. Performance
- Use **Livewire 3** for all interactive elements (POS, KDS, Admin Forms).
- Use **Cache** for global settings and feature toggles.

## 5. Development Workflow
- **Senior Review:** Every major logic change (Tax Engine, Stock Deduction) must be documented in the logic layer (Services).
- **Testing:** New core features must have a corresponding Pest test.
